<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebhookEvento;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CriaCatalogo;
use Tests\TestCase;

class EduzzWebhookTest extends TestCase
{
    use CriaCatalogo, DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalogo();
        Notification::fake();

        config(['reviteiros.webhooks.eduzz' => ['gratis' => 'cg', 'basic' => 'cb', 'plus' => null, 'premium' => 'cp']]);
    }

    private function enviar(string $codigo, string|int $status, string $transacao = 'T1', string $email = 'maria@exemplo.com')
    {
        return $this->post("/wp-json/automatorwp/webhooks/{$codigo}", [
            'cus_email'    => $email,
            'cus_name'     => 'Maria',
            'trans_status' => $status,
            'trans_cod'    => $transacao,
            'api_key'      => 'segredo',
        ]);
    }

    private function plano(): string
    {
        return User::where('email', 'maria@exemplo.com')->firstOrFail()->plano->slug;
    }

    public function test_pagamento_cria_conta_com_o_plano_e_envia_link_de_senha(): void
    {
        $this->enviar('cp', 3)->assertOk();

        $this->assertSame('premium', $this->plano());
        Notification::assertSentTo(User::first(), ResetPassword::class);
        $this->assertArrayNotHasKey('api_key', WebhookEvento::first()->payload);
    }

    public function test_formato_json_novo_atualiza_conta_existente(): void
    {
        User::factory()->create(['email' => 'maria@exemplo.com']);

        $this->postJson('/wp-json/automatorwp/webhooks/cb', [
            'event' => 'myeduzz.invoice_paid',
            'data'  => ['id' => 'F9', 'status' => 'paid', 'buyer' => ['email' => 'Maria@Exemplo.com']],
        ])->assertOk();

        $this->assertSame('basic', $this->plano());
        $this->assertSame(1, User::count());
        Notification::assertNothingSent();
    }

    public function test_status_nao_pago_nao_libera(): void
    {
        $this->enviar('cp', 1)->assertOk();

        $this->assertSame(0, User::count());
        $this->assertSame('ignorado: status sem ação', WebhookEvento::first()->resultado);
    }

    public function test_estorno_volta_para_gratis_e_reenvio_nao_devolve(): void
    {
        $this->enviar('cp', 3);
        $this->enviar('cp', 7);
        $this->assertSame('gratis', $this->plano());

        $this->enviar('cp', 3);
        $this->assertSame('gratis', $this->plano());
    }

    public function test_cancelamento_de_outra_fatura_nao_derruba_o_plano(): void
    {
        $this->enviar('cp', 3, 'T1');
        $this->enviar('cp', 4, 'T2');
        $this->assertSame('premium', $this->plano());

        $this->enviar('cp', 4, 'T1');
        $this->assertSame('gratis', $this->plano());
    }

    public function test_plano_menor_ou_gratis_nao_rebaixa(): void
    {
        $this->enviar('cp', 3, 'T1');
        $this->enviar('cb', 3, 'T2');
        $this->enviar('cg', 3, 'T3');

        $this->assertSame('premium', $this->plano());
    }

    public function test_codigo_desconhecido_responde_404(): void
    {
        $this->enviar('errado', 3)->assertNotFound();

        $this->assertSame(0, User::count());
    }
}
