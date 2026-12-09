<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\Concerns\CriaCatalogo;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use CriaCatalogo, DatabaseTruncation;

    public function test_visitante_vai_ao_cadastro_e_logado_ao_checkout_com_o_email_da_conta(): void
    {
        $this->seedCatalogo();
        config(['reviteiros.checkout.premium' => 'https://pay.hotmart.com/XYZ?off=abc']);

        $this->get(config('app.url').'/')
            ->assertSee('/cadastro?plano=premium', false)
            ->assertDontSee('https://pay.hotmart.com/XYZ', false);

        $this->actingAs(User::factory()->create(['email' => 'maria@exemplo.com']))
            ->get(config('app.url').'/')
            ->assertSee('https://pay.hotmart.com/XYZ?off=abc&amp;email=maria%40exemplo.com', false);
    }

    public function test_retorno_do_checkout_orienta_visitante_e_logado(): void
    {
        $this->seedCatalogo();

        $this->get(config('app.url').'/obrigado')->assertOk()->assertSee('definir a senha')->assertSee('noindex');

        $this->actingAs(User::factory()->create())
            ->get(config('app.url').'/obrigado')->assertOk()->assertSee('Ver meu plano');
    }
}
