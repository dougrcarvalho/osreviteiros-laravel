<?php

namespace Tests\Feature;

use Tests\TestCase;

class HtmlSemCacheTest extends TestCase
{
    public function test_paginas_html_enviam_no_cache(): void
    {
        $resposta = $this->get('/');

        $resposta->assertOk();
        $cache = $resposta->headers->get('Cache-Control');
        $this->assertStringContainsString('no-cache', $cache);
        $this->assertStringContainsString('no-store', $cache);
    }
}
