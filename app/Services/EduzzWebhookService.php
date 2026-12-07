<?php

namespace App\Services;

use App\Enums\OrigemPlano;
use App\Models\Plano;
use App\Models\PlanoHistorico;
use App\Models\User;
use App\Models\WebhookEvento;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

/**
 * Notificações da Eduzz. Cada plano tem a sua URL, então o plano vem da URL e
 * não do produto. Aceita o postback antigo (cus_email, trans_status) e o
 * formato JSON novo (event, data.buyer). Status não reconhecido não muda nada.
 */
class EduzzWebhookService
{
    private const PAGO = 'pago';

    private const ESTORNADO = 'estornado';

    private const CANCELADO = 'cancelado';

    public function __construct(
        private PlanoService $planos,
        private CadastroService $cadastros,
        private AssinaturaService $assinaturas,
    ) {}

    public function processar(string $slugPlano, array $payload): WebhookEvento
    {
        $status = $this->primeiro($payload, ['trans_status', 'event_name', 'event', 'data.status']);
        $email  = Str::lower(trim((string) $this->primeiro($payload, ['cus_email', 'data.buyer.email', 'data.student.email', 'customer.email', 'email'])));

        // Gravado antes de processar: se algo falhar, a notificação não se perde
        $evento = WebhookEvento::create([
            'gateway'   => OrigemPlano::Eduzz->value,
            'plano'     => $slugPlano,
            'email'     => $email ?: null,
            'status'    => $status !== null ? Str::limit((string) $status, 90, '') : null,
            'transacao' => $this->primeiro($payload, ['trans_cod', 'data.transaction.id', 'data.id']),
            'payload'   => collect($payload)->except(['api_key', 'originSecret'])->all(),
        ]);

        $resultado = $this->aplicar($evento, $this->situacao($payload));

        $evento->update(['resultado' => $resultado]);
        Log::info('Webhook Eduzz', ['evento' => $evento->id, 'plano' => $slugPlano, 'resultado' => $resultado]);

        return $evento;
    }

    private function aplicar(WebhookEvento $evento, ?string $situacao): string
    {
        $plano = $this->planos->porSlug($evento->plano);

        if (! $plano) {
            return 'ignorado: plano não cadastrado';
        }

        if (! filter_var($evento->email, FILTER_VALIDATE_EMAIL)) {
            return 'ignorado: sem e-mail do comprador';
        }

        // O plano grátis não tem pagamento a confirmar: qualquer notificação que
        // não seja de cancelamento/estorno cria a conta.
        if (! $plano->isPago()) {
            return in_array($situacao, [self::ESTORNADO, self::CANCELADO], true)
                ? 'ignorado: cancelamento do plano grátis'
                : $this->cadastrarGratis($evento);
        }

        return match ($situacao) {
            self::PAGO      => $this->liberar($evento, $plano),
            self::ESTORNADO => $this->revogar($evento, $plano),
            self::CANCELADO => $this->cancelar($evento, $plano),
            default         => 'ignorado: status sem ação',
        };
    }

    private function cadastrarGratis(WebhookEvento $evento): string
    {
        if (User::where('email', $evento->email)->exists()) {
            return 'ignorado: conta já existe';
        }

        $this->criarConta($evento);

        return 'conta grátis criada';
    }

    private function liberar(WebhookEvento $evento, Plano $plano): string
    {
        // Reenvio de um "pago" que já foi estornado não devolve o acesso
        if ($this->historico($evento)?->whereHas('planoNovo', fn ($query) => $query->where('pago', false))->exists()) {
            return 'ignorado: transação já estornada ou cancelada';
        }

        $user = User::where('email', $evento->email)->first();
        $nova = ! $user;
        $user ??= $this->criarConta($evento);

        if ($user->plano && $user->plano->ordem > $plano->ordem) {
            return "ignorado: já tem plano superior ({$user->plano->nome})";
        }

        $this->assinaturas->alterarPlano($user, $plano, OrigemPlano::Eduzz, 'Pagamento confirmado', $evento->transacao);

        return $nova ? "conta criada com o plano {$plano->nome}" : "plano {$plano->nome} liberado";
    }

    private function revogar(WebhookEvento $evento, Plano $plano): string
    {
        $user = User::where('email', $evento->email)->first();

        if (! $user || $user->plano_id !== $plano->id) {
            return 'ignorado: usuário não está neste plano';
        }

        $this->assinaturas->alterarPlano($user, $this->planos->gratis(), OrigemPlano::Eduzz, 'Estorno ou cancelamento', $evento->transacao);

        return 'voltou para o grátis';
    }

    /**
     * Fatura cancelada só tira o acesso se foi ela que o liberou: uma segunda
     * tentativa de compra não paga não pode derrubar quem já assina.
     */
    private function cancelar(WebhookEvento $evento, Plano $plano): string
    {
        return $this->historico($evento)?->where('plano_novo_id', $plano->id)->exists()
            ? $this->revogar($evento, $plano)
            : 'ignorado: cancelamento de transação que não liberou o plano (conferir)';
    }

    private function historico(WebhookEvento $evento)
    {
        return $evento->transacao
            ? PlanoHistorico::where('origem', OrigemPlano::Eduzz)->where('referencia', $evento->transacao)
            : null;
    }

    /** Comprou sem ter conta: cria e envia o link para definir a senha */
    private function criarConta(WebhookEvento $evento): User
    {
        $payload = $evento->payload;

        $user = $this->cadastros->cadastrar([
            'name'     => $this->primeiro($payload, ['cus_name', 'data.buyer.name', 'data.student.name', 'customer.name', 'name']) ?: Str::before($evento->email, '@'),
            'email'    => $evento->email,
            'password' => Str::random(40),
        ]);

        try {
            Password::sendResetLink(['email' => $user->email]);
        } catch (Throwable $e) {
            // Falha no e-mail não pode impedir a liberação do plano
            report($e);
        }

        return $user;
    }

    private function situacao(array $payload): ?string
    {
        // Postback antigo: código numérico da fatura (3 paga, 4 cancelada, 7 reembolsada)
        if (is_numeric($codigo = data_get($payload, 'trans_status'))) {
            return match ((int) $codigo) {
                3       => self::PAGO,
                4       => self::CANCELADO,
                7       => self::ESTORNADO,
                default => null,
            };
        }

        $texto = Str::lower((string) $this->primeiro($payload, ['event_name', 'event', 'data.status']));

        return match (Str::afterLast($texto, '.')) {
            'invoice_paid', 'paid'                                                  => self::PAGO,
            'invoice_refunded', 'refunded', 'invoice_chargeback', 'chargeback'      => self::ESTORNADO,
            'invoice_canceled', 'canceled', 'contract_canceled'                     => self::CANCELADO,
            default                                                                 => null,
        };
    }

    private function primeiro(array $payload, array $chaves): ?string
    {
        foreach ($chaves as $chave) {
            $valor = data_get($payload, $chave);

            if (is_scalar($valor) && (string) $valor !== '') {
                return (string) $valor;
            }
        }

        return null;
    }
}
