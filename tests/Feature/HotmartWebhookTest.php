<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebhookEvento;
use App\Notifications\AcessoLiberado;
use App\Services\CancelamentoService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CriaCatalogo;
use Tests\TestCase;

class HotmartWebhookTest extends TestCase
{
    use CriaCatalogo, DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalogo();
        Notification::fake();

        config(['reviteiros.webhooks.hotmart.hottok' => 'token-de-teste']);
    }

    private function enviar(string $plano, array $payload, ?string $hottok = 'token-de-teste')
    {
        return $this->postJson(config('app.url')."/webhooks/hotmart/{$plano}", $payload, array_filter(['X-HOTMART-HOTTOK' => $hottok]));
    }

    private function compra(string $plano = 'premium', string $evento = 'PURCHASE_APPROVED', string $transacao = 'HP1')
    {
        return $this->enviar($plano, ['event' => $evento, 'data' => [
            'buyer'    => ['email' => 'Maria@Exemplo.com', 'name' => 'Maria'],
            'purchase' => ['transaction' => $transacao],
        ]])->assertOk();
    }

    private function cancelamento(string $plano = 'premium', int $dias = 10)
    {
        return $this->enviar($plano, ['event' => 'SUBSCRIPTION_CANCELLATION', 'data' => [
            'subscriber'       => ['email' => 'maria@exemplo.com'],
            'date_next_charge' => now()->addDays($dias)->getTimestampMs(),
        ]])->assertOk();
    }

    private function user(): User
    {
        return User::where('email', 'maria@exemplo.com')->firstOrFail();
    }

    private function efetivarApos(int $dias): void
    {
        $this->travel($dias)->days();
        $this->artisan('reviteiros:efetivar-cancelamentos')->assertSuccessful();
    }

    public function test_hottok_errado_ou_ausente_e_recusado(): void
    {
        $this->enviar('premium', ['event' => 'PURCHASE_APPROVED'], 'outro')->assertUnauthorized();
        $this->enviar('premium', ['event' => 'PURCHASE_APPROVED'], null)->assertUnauthorized();

        config(['reviteiros.webhooks.hotmart.hottok' => null]);
        $this->enviar('premium', ['event' => 'PURCHASE_APPROVED'])->assertUnauthorized();

        $this->assertSame(0, WebhookEvento::count());
    }

    public function test_compra_sem_cadastro_cria_conta_e_o_link_define_a_senha(): void
    {
        $this->compra();

        $this->assertSame('premium', $this->user()->plano->slug);

        $token = null;
        Notification::assertSentTo($this->user(), AcessoLiberado::class, function ($aviso) use (&$token) {
            $token = $aviso->token;

            return true;
        });

        // Dois dias depois: a redefinição comum (60 min) já teria expirado
        $this->travel(2)->days();
        $this->post(config('app.url').'/redefinir-senha', [
            'token' => $token, 'convite' => 1, 'email' => 'maria@exemplo.com',
            'password' => 'senha-nova-123', 'password_confirmation' => 'senha-nova-123',
        ])->assertRedirect(route('login'));
    }

    public function test_compra_atualiza_conta_existente_sem_enviar_convite(): void
    {
        User::factory()->create(['email' => 'maria@exemplo.com']);

        $this->compra('basic');

        $this->assertSame('basic', $this->user()->plano->slug);
        $this->assertSame(1, User::count());
        Notification::assertNothingSent();
    }

    public function test_cancelamento_mantem_o_acesso_ate_o_vencimento(): void
    {
        $this->compra();
        $this->cancelamento();

        // Reenvio da mesma compra (COMPLETE) não desfaz o cancelamento
        $this->compra(evento: 'PURCHASE_COMPLETE');

        $this->efetivarApos(9);
        $this->assertSame('premium', $this->user()->plano->slug);

        $this->efetivarApos(2);
        $this->assertSame('gratis', $this->user()->plano->slug);
        $this->assertNull(app(CancelamentoService::class)->pendente($this->user()));
    }

    public function test_area_do_assinante_mostra_ate_quando_vale_e_nao_deixa_desistir(): void
    {
        $this->compra();
        $this->cancelamento();

        $this->actingAs($this->user())->get(config('app.url').'/minha-conta/plano')
            ->assertSee('Seu acesso continua até')
            ->assertDontSee('Desistir do cancelamento');

        app(CancelamentoService::class)->desfazer($this->user());
        $this->assertNotNull(app(CancelamentoService::class)->agendado($this->user()));
    }

    public function test_nova_cobranca_desfaz_o_cancelamento_agendado(): void
    {
        $this->compra();
        $this->cancelamento();
        $this->compra(transacao: 'HP2');

        $this->efetivarApos(11);

        $this->assertSame('premium', $this->user()->plano->slug);
    }

    public function test_trocar_de_premium_para_basic_entra_no_vencimento(): void
    {
        $this->compra();
        $this->cancelamento();
        $this->compra('basic', transacao: 'HP2');
        $this->assertSame('premium', $this->user()->plano->slug);

        $this->efetivarApos(11);

        $this->assertSame('basic', $this->user()->plano->slug);
    }

    public function test_cancelar_o_basic_depois_do_upgrade_nao_afeta_o_premium(): void
    {
        $this->compra('basic');
        $this->compra('premium', transacao: 'HP2');
        $this->cancelamento('basic');

        $this->efetivarApos(11);

        $this->assertSame('premium', $this->user()->plano->slug);
    }

    public function test_cancelamento_com_pagamento_atrasado_e_imediato(): void
    {
        $this->compra();
        $this->compra(evento: 'PURCHASE_DELAYED', transacao: 'HP2');
        $this->assertSame('premium', $this->user()->plano->slug);

        $this->cancelamento();

        $this->assertSame('gratis', $this->user()->plano->slug);
    }

    public function test_estorno_e_imediato_e_reenvio_nao_devolve(): void
    {
        $this->compra();
        $this->compra(evento: 'PURCHASE_REFUNDED');
        $this->assertSame('gratis', $this->user()->plano->slug);

        $this->compra();
        $this->assertSame('gratis', $this->user()->plano->slug);
    }

    public function test_compra_cancelada_de_outra_transacao_nao_derruba_o_plano(): void
    {
        $this->compra();
        $this->compra(evento: 'PURCHASE_CANCELED', transacao: 'HP2');

        $this->assertSame('premium', $this->user()->plano->slug);
    }
}
