<?php

use App\Http\Controllers\EduzzWebhookController;
use Illuminate\Support\Facades\Route;

// Sem sessão nem CSRF: quem chama é o gateway.
// Mesmas URLs do AutomatorWP (WordPress), para não precisar alterar a Eduzz.
Route::post('/wp-json/automatorwp/webhooks/{codigo}', EduzzWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.eduzz');
