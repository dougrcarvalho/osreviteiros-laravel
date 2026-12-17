<?php

namespace Tests\Feature;

use App\Models\Plano;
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

    public function test_cadastro_leva_a_origem_do_anuncio_ate_o_checkout(): void
    {
        $this->seedCatalogo();
        Plano::where('slug', 'premium')->update(['checkout_url' => 'https://pay.hotmart.com/XYZ?off=abc']);

        $origem = ['utm_source' => 'meta', 'utm_campaign' => 'teste', 'fbclid' => 'teste123'];
        $envio = config('app.url').'/cadastro?'.http_build_query($origem);

        $this->get($envio.'&plano=premium')->assertOk()->assertSee('action="'.e($envio).'"', false);

        $destino = $this->post($envio, [
            'plano' => 'premium',
            'name' => 'Maria',
            'email' => 'maria@exemplo.com',
            'telefone' => '(11) 91234-5678',
            'password' => 'senha-segura-123',
            'password_confirmation' => 'senha-segura-123',
        ])->assertRedirect()->headers->get('Location');

        parse_str(parse_url($destino, PHP_URL_QUERY), $query);

        $this->assertStringStartsWith('https://pay.hotmart.com/XYZ?off=abc', $destino);
        $this->assertSame($origem + ['src' => 'meta|teste', 'sck' => 'teste123', 'xcod' => 'teste123'], array_intersect_key($query, $origem + ['src' => 1, 'sck' => 1, 'xcod' => 1]));
        $this->assertSame('maria@exemplo.com', $query['email']);
    }

    public function test_retorno_do_checkout_orienta_visitante_e_logado(): void
    {
        $this->seedCatalogo();

        $this->get(config('app.url').'/obrigado')->assertOk()->assertSee('definir a senha')->assertSee('noindex');

        $this->actingAs(User::factory()->create())
            ->get(config('app.url').'/obrigado')->assertOk()->assertSee('Ver meu plano');
    }
}
