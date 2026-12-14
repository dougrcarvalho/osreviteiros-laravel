<?php

namespace App\Services;

use App\Enums\OrigemPlano;
use App\Models\Plano;
use App\Models\User;
use App\Models\WebhookEvento;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Webhook 2.0 da Hotmart. Cada plano tem a sua URL, que recebe todos os eventos
 * do produto; o que fazer vem do campo `event`.
 */
class HotmartWebhookService
{
    private const GATEWAY = 'hotmart';

    private const PAGAMENTOS = ['PURCHASE_APPROVED', 'PURCHASE_COMPLETE'];

    private const ESTORNOS = ['PURCHASE_REFUNDED', 'PURCHASE_CHARGEBACK'];

    public function __construct(
        private PlanoService $planos,
        private CadastroService $cadastros,
        private AssinaturaService $assinaturas,
        private CancelamentoService $cancelamentos,
    ) {}

    public function processar(string $slugPlano, array $payload): WebhookEvento
    {
        // SUBSCRIPTION_CANCELLATION traz o assinante em data.subscriber, as compras em data.buyer
        $email = data_get($payload, 'data.buyer.email') ?? data_get($payload, 'data.subscriber.email');
        $email = is_string($email) ? Str::lower(trim($email)) : '';

        // Gravado antes de processar: se algo falhar, a notificação não se perde
        $evento = WebhookEvento::create([
            'gateway'   => self::GATEWAY,
            'plano'     => $slugPlano,
            'email'     => $email ?: null,
            'status'    => Str::limit((string) data_get($payload, 'event'), 90, '') ?: null,
            'transacao' => data_get($payload, 'data.purchase.transaction'),
            'payload'   => collect($payload)->except('hottok')->all(),
        ]);

        $resultado = $this->aplicar($evento);

        $evento->update(['resultado' => $resultado]);
        Log::info('Webhook Hotmart', ['evento' => $evento->id, 'plano' => $slugPlano, 'resultado' => $resultado]);

        return $evento;
    }

    private function aplicar(WebhookEvento $evento): string
    {
        $plano = $this->planos->porSlug($evento->plano);

        if (! $plano) {
            return 'ignorado: plano não cadastrado';
        }

        if (! filter_var($evento->email, FILTER_VALIDATE_EMAIL)) {
            return 'ignorado: sem e-mail do comprador';
        }

        return match (true) {
            in_array($evento->status, self::PAGAMENTOS, true) => $this->liberar($evento, $plano),
            in_array($evento->status, self::ESTORNOS, true)   => $this->revogar($evento, $plano, 'Estorno ou chargeback'),
            $evento->status === 'PURCHASE_CANCELED'           => $this->cancelarCompra($evento, $plano),
            $evento->status === 'SUBSCRIPTION_CANCELLATION'   => $this->cancelarAssinatura($evento, $plano),
            // A Hotmart ainda tenta cobrar; se desistir, envia o cancelamento da assinatura
            $evento->status === 'PURCHASE_DELAYED'            => 'registrado: pagamento atrasado, acesso mantido',
            default                                           => 'ignorado: evento sem ação',
        };
    }

    private function liberar(WebhookEvento $evento, Plano $plano): string
    {
        // Reenvio de um "aprovado" que já foi estornado não devolve o acesso
        if ($this->anteriores($evento)?->where(fn ($query) => $query
            ->whereIn('status', self::ESTORNOS)
            ->orWhere(fn ($q) => $q->where('status', 'PURCHASE_CANCELED')->where('resultado', 'voltou para o grátis')))->exists()) {
            return 'ignorado: transação já estornada ou cancelada';
        }

        // PURCHASE_COMPLETE chega dias depois do APPROVED, com a mesma transação: não pode
        // desfazer um cancelamento feito nesse intervalo
        if ($this->anteriores($evento)?->whereIn('status', self::PAGAMENTOS)->where('resultado', 'not like', 'ignorado%')->exists()) {
            return 'ignorado: transação já processada';
        }

        $user = User::where('email', $evento->email)->first();
        $nova = ! $user;
        $user ??= $this->cadastros->cadastrarComprador($this->nome($evento), $evento->email,
            telefone: (string) data_get($evento->payload, 'data.buyer.checkout_phone'));

        if ($user->plano && $user->plano->ordem > $plano->ordem) {
            // Cancelou o plano maior e assinou este: entra quando o período pago terminar
            if ($agendado = $this->cancelamentos->agendado($user)) {
                $agendado->update(['plano_destino_id' => $plano->id]);

                return "plano {$plano->nome} entra quando o {$user->plano->nome} terminar";
            }

            return "ignorado: já tem plano superior ({$user->plano->nome})";
        }

        $this->assinaturas->alterarPlano($user, $plano, OrigemPlano::Hotmart, 'Pagamento confirmado', $evento->transacao);
        $this->cancelamentos->concluirAgendados($user);

        return $nova ? "conta criada com o plano {$plano->nome}" : "plano {$plano->nome} liberado";
    }

    /** Perde o acesso na hora */
    private function revogar(WebhookEvento $evento, Plano $plano, string $motivo): string
    {
        $user = User::where('email', $evento->email)->first();

        if (! $user || $user->plano_id !== $plano->id) {
            return $this->foraDoPlano($user, $plano);
        }

        $this->assinaturas->alterarPlano($user, $this->planos->gratis(), OrigemPlano::Hotmart, $motivo, $evento->transacao);

        return 'voltou para o grátis';
    }

    /**
     * Compra cancelada só tira o acesso se foi ela que o liberou: uma nova
     * tentativa recusada não pode derrubar quem já assina.
     */
    private function cancelarCompra(WebhookEvento $evento, Plano $plano): string
    {
        return $this->anteriores($evento)?->whereIn('status', self::PAGAMENTOS)->where('resultado', 'not like', 'ignorado%')->exists()
            ? $this->revogar($evento, $plano, 'Compra cancelada')
            : 'ignorado: cancelamento de compra que não liberou o plano';
    }

    /** O acesso continua até o vencimento (data da próxima cobrança) */
    private function cancelarAssinatura(WebhookEvento $evento, Plano $plano): string
    {
        $user = User::where('email', $evento->email)->first();

        if (! $user || $user->plano_id !== $plano->id) {
            return $this->foraDoPlano($user, $plano);
        }

        // Cancelada por falta de pagamento: não há período pago a respeitar
        if ($this->ultimaCobranca($evento, ['PURCHASE_APPROVED', 'PURCHASE_DELAYED'])?->status === 'PURCHASE_DELAYED') {
            return $this->revogar($evento, $plano, 'Assinatura cancelada com pagamento atrasado');
        }

        $vencimento = $this->data(data_get($evento->payload, 'data.date_next_charge'))
            ?? $this->data(data_get($this->ultimaCobranca($evento, ['PURCHASE_APPROVED'])?->payload, 'data.purchase.date_next_charge'));

        if (! $vencimento) {
            $this->cancelamentos->solicitar($user, 'Cancelado na Hotmart sem data de vencimento: conferir e aplicar o plano Grátis no fim do período.');

            return 'cancelamento sem data de vencimento (conferir)';
        }

        if ($vencimento->isPast()) {
            return $this->revogar($evento, $plano, 'Assinatura cancelada');
        }

        $this->cancelamentos->agendar($user, $vencimento);

        return 'cancelamento agendado para '.$vencimento->format('d/m/Y');
    }

    /** Cancelou/estornou um plano que não é o atual: no máximo desfaz a troca que estava agendada */
    private function foraDoPlano(?User $user, Plano $plano): string
    {
        $agendado = $user ? $this->cancelamentos->agendado($user) : null;

        if ($agendado?->plano_destino_id === $plano->id) {
            $agendado->update(['plano_destino_id' => null]);

            return "plano {$plano->nome} não entra mais no fim do período";
        }

        return 'ignorado: usuário não está neste plano';
    }

    /** Notificações anteriores da mesma transação */
    private function anteriores(WebhookEvento $evento)
    {
        return $evento->transacao
            ? WebhookEvento::where('gateway', self::GATEWAY)->where('transacao', $evento->transacao)->where('id', '<', $evento->id)
            : null;
    }

    private function ultimaCobranca(WebhookEvento $evento, array $status): ?WebhookEvento
    {
        return WebhookEvento::where('gateway', self::GATEWAY)
            ->where('email', $evento->email)
            ->where('plano', $evento->plano)
            ->whereIn('status', $status)
            ->latest('id')
            ->first();
    }

    private function nome(WebhookEvento $evento): string
    {
        return (string) data_get($evento->payload, 'data.buyer.name') ?: Str::before($evento->email, '@');
    }

    /** A Hotmart manda milissegundos; alguns exemplos da documentação usam texto */
    private function data(mixed $valor): ?Carbon
    {
        if (is_numeric($valor)) {
            return $valor > 0 ? Carbon::createFromTimestamp((int) ($valor > 99_999_999_999 ? $valor / 1000 : $valor), config('app.timezone')) : null;
        }

        try {
            return is_string($valor) && $valor !== '' ? Carbon::parse($valor)->setTimezone(config('app.timezone')) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
