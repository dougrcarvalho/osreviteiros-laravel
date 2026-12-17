<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

class RastreamentoTest extends TestCase
{
    use DatabaseTruncation;

    public function test_tags_entram_uma_vez_em_cada_layout(): void
    {
        config(['reviteiros.rastreamento' => true]);

        $faq = 'http://'.config('reviteiros.faq_central.dominio').'/';

        foreach (['/', '/cadastro', '/login', $faq] as $url) {
            $html = $this->get(str_starts_with($url, 'http') ? $url : config('app.url').$url)->assertOk()->getContent();

            foreach (["'dataLayer','GTM-NTKWMB77'", 'ns.html?id=GTM-NTKWMB77', "fbq('init', '3438734486275449')", '_osrevUtmInit = true', '_osrevEventosInit = true', '_osrevAssinarInit = true'] as $trecho) {
                $this->assertSame(1, substr_count($html, $trecho), "{$url}: {$trecho}");
            }

            $this->assertLessThan(strpos($html, '_osrevEventosInit'), strpos($html, '_osrevUtmInit'));
            $this->assertLessThan(strpos($html, '_osrevAssinarInit'), strpos($html, '_osrevEventosInit'));
        }
    }

    public function test_nao_rastreia_a_redefinicao_de_senha(): void
    {
        config(['reviteiros.rastreamento' => true]);

        $this->get('/redefinir-senha/abc?email=a@b.com')
            ->assertOk()
            ->assertDontSee('GTM-NTKWMB77', false)
            ->assertDontSee('3438734486275449', false);
    }

    public function test_desligado_nao_inclui_nada(): void
    {
        config(['reviteiros.rastreamento' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('GTM-NTKWMB77', false)
            ->assertDontSee('_osrevUtmInit', false);
    }
}
