<?php

namespace App\Services;

use App\Models\SolicitacaoCancelamento;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Cancelamento de assinatura. A cobrança é no gateway, então há dois momentos:
 * - o assinante pede pelo site: o pedido fica pendente na Auditoria para a equipe cancelar no gateway;
 * - o gateway confirma (webhook): o pedido ganha `efetivar_em` (fim do período pago) e o plano
 *   muda sozinho nessa data (AssinaturaService::efetivarCancelamentos).
 */
class CancelamentoService
{
    public function __construct(private AuditoriaService $auditoria) {}

    public function pendente(User $user): ?SolicitacaoCancelamento
    {
        return $user->cancelamentos()->pendentes()->latest('id')->first();
    }

    public function solicitar(User $user, ?string $motivo = null): ?SolicitacaoCancelamento
    {
        if (! $user->plano?->isPago()) {
            return null;
        }

        if ($existente = $this->pendente($user)) {
            return $existente;
        }

        $pedido = $user->cancelamentos()->create([
            'plano_id' => $user->plano_id,
            'motivo'   => filled($motivo) ? mb_substr(trim($motivo), 0, 1000) : null,
        ]);

        $this->auditoria->registrar(
            'cancelamento_solicitado',
            $user,
            "{$user->email} solicitou o cancelamento do plano {$user->plano->nome}",
            filled($pedido->motivo) ? ['motivo' => ['de' => null, 'para' => $pedido->motivo]] : null,
            forcar: true,
        );

        return $pedido;
    }

    /** Cancelamento já confirmado no gateway, aguardando o fim do período pago */
    public function agendado(User $user): ?SolicitacaoCancelamento
    {
        return $user->cancelamentos()->pendentes()->whereNotNull('efetivar_em')->latest('id')->first();
    }

    public function agendar(User $user, CarbonInterface $efetivarEm): SolicitacaoCancelamento
    {
        $pedido = $this->pendente($user) ?? $user->cancelamentos()->make();
        $pedido->fill(['plano_id' => $user->plano_id, 'efetivar_em' => $efetivarEm])->save();

        $this->auditoria->registrar(
            'cancelamento_solicitado',
            $user,
            "Assinatura de {$user->email} cancelada no gateway: plano {$user->plano->nome} até {$efetivarEm->format('d/m/Y')}",
            forcar: true,
        );

        return $pedido;
    }

    /** O assinante desistiu do pedido enquanto ele ainda estava pendente */
    public function desfazer(User $user): void
    {
        $pedido = $this->pendente($user);

        // Já cancelado no gateway: não dá para desistir pelo site, só assinando de novo
        if (! $pedido || $pedido->efetivar_em) {
            return;
        }

        $pedido->update(['atendida_em' => now()]);

        $this->auditoria->registrar('cancelamento_desfeito', $user, "{$user->email} desistiu do cancelamento do plano", forcar: true);
    }

    /** Plano virou grátis: os pedidos pendentes foram atendidos */
    public function concluirPendentes(User $user): void
    {
        $user->cancelamentos()->pendentes()->update(['atendida_em' => now()]);
    }

    /** Voltou a pagar ou mudou de plano: o que estava agendado não vale mais */
    public function concluirAgendados(User $user): void
    {
        $user->cancelamentos()->pendentes()->whereNotNull('efetivar_em')->update(['atendida_em' => now()]);
    }
}
