<?php

namespace Tests\Feature;

use App\Models\Plano;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\Concerns\CriaCatalogo;
use Tests\TestCase;

class CadastroTest extends TestCase
{
    use CriaCatalogo, DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalogo();
    }

    private function dados(array $extra = []): array
    {
        return $extra + [
            'name'                  => 'Maria Arquiteta',
            'email'                 => 'maria@exemplo.com',
            'password'              => 'SenhaForte123',
            'telefone' => '(11) 91234-5678',
            'password_confirmation' => 'SenhaForte123',
        ];
    }

    public function test_cadastro_gratis_loga_e_volta_para_familias(): void
    {
        $this->post('/cadastro', $this->dados(['plano' => 'gratis']))
            ->assertRedirect(route('familias.index'));

        $this->assertAuthenticated();
        $this->assertSame('gratis', User::first()->plano->slug);
    }

    public function test_plano_pago_so_vale_apos_pagamento(): void
    {
        Plano::where('slug', 'premium')->update(['checkout_url' => 'https://pay.hotmart.com/XYZ']);

        $resposta = $this->post('/cadastro', $this->dados(['plano' => 'premium']));

        $resposta->assertRedirectContains('https://pay.hotmart.com/XYZ?email=maria%40exemplo.com');
        $this->assertFalse(User::first()->hasPlano(), 'Plano pago não pode ser liberado antes do webhook.');
    }

    public function test_popup_avisa_quando_o_plano_nao_tem_checkout(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('familias.index'))
            ->assertSee('Assinatura indisponível no momento');
    }

    public function test_seeder_sem_variavel_mantem_o_checkout_do_painel(): void
    {
        config(['reviteiros.checkout.premium' => null]);
        Plano::where('slug', 'premium')->update(['checkout_url' => 'https://chk.eduzz.com/ABC']);

        $this->seed(\Database\Seeders\PlanoSeeder::class);

        $this->assertSame('https://chk.eduzz.com/ABC', Plano::where('slug', 'premium')->value('checkout_url'));
    }

    public function test_plus_nao_e_oferecido_no_cadastro(): void
    {
        $this->get('/cadastro?plano=plus')
            ->assertOk()
            ->assertDontSee('value="plus"', false)
            ->assertSee('value="premium"', false);

        $this->post('/cadastro', $this->dados(['plano' => 'plus']))
            ->assertSessionHasErrors('plano');
        $this->assertGuest();
    }

    public function test_login_e_logout(): void
    {
        $user = $this->usuario('basic');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('familias.index'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('familias.index'));
        $this->assertGuest();
    }

    public function test_paginas_publicas(): void
    {
        $familia = $this->familia('Mesa Teste');

        $this->get('/')->assertOk();
        $this->get('/acessar-familias-revit-bim')->assertOk()->assertSee('Mesa Teste');
        $this->get($familia->urlPublica())->assertOk()->assertSee('og:title', false);
        $this->get('/familias/mesa-teste')->assertRedirect('/acessar-familias-revit-bim/mesa-teste'); // URL anterior
        $this->get('/cadastro?plano=basic')->assertOk();
        $this->get('/login')->assertOk();
    }

    public function test_telefone_e_obrigatorio_e_salvo_sem_mascara(): void
    {
        $this->post('/cadastro', $this->dados(['telefone' => '']))->assertSessionHasErrors('telefone');
        $this->post('/cadastro', $this->dados(['telefone' => '1234']))->assertSessionHasErrors('telefone');

        $this->post('/cadastro', $this->dados())->assertSessionHasNoErrors();
        $this->assertSame('11912345678', \App\Models\User::latest('id')->first()->telefone);
    }
}
