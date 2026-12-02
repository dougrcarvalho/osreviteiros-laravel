<?php

namespace Tests\Feature;

use App\Models\Familia;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

class HtmlSemCacheTest extends TestCase
{
    use DatabaseTruncation;

    public function test_pagina_do_item_envia_no_cache(): void
    {
        $familia = Familia::factory()->create(['ativo' => true, 'tipo' => 'familia']);

        $resposta = $this->get($familia->urlPublica());

        $resposta->assertOk();
        $cache = $resposta->headers->get('Cache-Control');
        $this->assertStringContainsString('no-cache', $cache);
        $this->assertStringContainsString('no-store', $cache);
    }

    public function test_home_nao_recebe_o_header(): void
    {
        $this->assertStringNotContainsString('no-store', (string) $this->get('/')->headers->get('Cache-Control'));
    }
}
