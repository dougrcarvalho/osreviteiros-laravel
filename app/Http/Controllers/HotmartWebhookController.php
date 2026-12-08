<?php

namespace App\Http\Controllers;

use App\Services\HotmartWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HotmartWebhookController extends Controller
{
    /** Autenticação pelo hottok da conta; sem HOTMART_HOTTOK configurado, tudo é recusado */
    public function __invoke(Request $request, string $plano, HotmartWebhookService $webhooks): JsonResponse
    {
        $esperado = (string) config('reviteiros.webhooks.hotmart.hottok');
        $recebido = $request->header('X-HOTMART-HOTTOK') ?? $request->input('hottok');

        abort_unless($esperado !== '' && is_string($recebido) && hash_equals($esperado, $recebido), 401);

        if ($payload = $request->post()) {
            $webhooks->processar($plano, $payload);
        }

        return response()->json(['ok' => true]);
    }
}
