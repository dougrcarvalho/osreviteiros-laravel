<?php

namespace App\Http\Controllers;

use App\Services\EduzzWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EduzzWebhookController extends Controller
{
    /** O código no fim da URL é o segredo que identifica o plano */
    public function __invoke(Request $request, string $codigo, EduzzWebhookService $webhooks): JsonResponse
    {
        $plano = collect(config('reviteiros.webhooks.eduzz'))
            ->search(fn ($esperado) => $esperado && hash_equals($esperado, $codigo));

        abort_if($plano === false, 404);

        // Teste de URL sem conteúdo
        if ($payload = $request->post()) {
            $webhooks->processar($plano, $payload);
        }

        return response()->json(['ok' => true]);
    }
}
