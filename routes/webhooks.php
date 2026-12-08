<?php

use App\Http\Controllers\EduzzWebhookController;
use App\Http\Controllers\HotmartWebhookController;
use Illuminate\Support\Facades\Route;

// Sem sessão nem CSRF: quem chama é o gateway.
// Hotmart: uma URL por plano, com todos os eventos do produto (autenticação pelo hottok)
Route::post('/webhooks/hotmart/{plano}', HotmartWebhookController::class)
    ->whereIn('plano', ['basic', 'plus', 'premium'])
    ->middleware('throttle:120,1')
    ->name('webhooks.hotmart');

// Eduzz. Mesmas URLs do AutomatorWP (WordPress), para não precisar alterar a Eduzz.
Route::post('/wp-json/automatorwp/webhooks/{codigo}', EduzzWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.eduzz');
