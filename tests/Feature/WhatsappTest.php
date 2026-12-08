<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

class WhatsappTest extends TestCase
{
    use DatabaseTruncation;

    private const URL = 'https://wa.me/5511999999999';

    public function test_botao_flutuante_aparece_fora_das_bibliotecas(): void
    {
        config(['reviteiros.home.whatsapp_url' => self::URL]);

        foreach (['/', '/fabricantes', '/login'] as $caminho) {
            $this->get($caminho)->assertOk()->assertSee('class="rv-whatsapp"', false)->assertSee(self::URL, false);
        }
    }

    public function test_botao_flutuante_nao_aparece_nas_bibliotecas(): void
    {
        config(['reviteiros.home.whatsapp_url' => self::URL]);

        foreach (['familias.index', 'texturas.index', 'projetos.index'] as $rota) {
            $this->followingRedirects()->get(route($rota))->assertOk()->assertDontSee('rv-whatsapp', false);
        }
    }

    public function test_sem_link_configurado_nao_ha_botao(): void
    {
        config(['reviteiros.home.whatsapp_url' => '#']);

        $this->get('/')->assertOk()->assertDontSee('rv-whatsapp', false);
    }
}
