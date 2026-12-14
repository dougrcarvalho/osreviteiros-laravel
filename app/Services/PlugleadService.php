<?php

namespace App\Services;

use App\Jobs\EnviarCadastroPluglead;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Throwable;

/**
 * Avisa o Pluglead (onboarding) de cada conta criada. O fluxo de lá foi montado
 * com os campos da Eduzz, então o corpo segue o webhook da MyEduzz.
 */
class PlugleadService
{
    /** Segredos da Eduzz que não podem sair daqui */
    private const SEGREDOS = ['api_key', 'originSecret', 'data.producer.originSecret'];

    /** @param  array|null  $eduzz  notificação da Eduzz que criou a conta, repassada como chegou */
    public function avisarCadastro(User $user, ?array $eduzz = null): void
    {
        if (! config('services.pluglead.webhook_url')) {
            return;
        }

        try {
            EnviarCadastroPluglead::dispatch($this->corpo($user, $eduzz))->afterCommit();
        } catch (Throwable $e) {
            // O Pluglead nunca pode impedir o cadastro
            report($e);
        }
    }

    private function corpo(User $user, ?array $eduzz): array
    {
        if ($eduzz) {
            return Arr::except($eduzz, self::SEGREDOS);
        }

        return [
            'id'    => (string) Str::uuid(),
            'event' => 'myeduzz.invoice_paid',
            'data'  => [
                'id'     => (string) $user->id,
                'status' => 'paid',
                'buyer'  => array_filter([
                    'name'      => $user->name,
                    'email'     => $user->email,
                    'phone'     => $user->telefone,
                    'cellphone' => $user->telefone,
                ]),
            ],
            'sentDate' => now()->toIso8601ZuluString('millisecond'),
        ];
    }
}
