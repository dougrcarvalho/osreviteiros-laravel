<?php

namespace App\Http\Controllers;

use App\Models\PluginDownload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PluginController extends Controller
{
    /**
     * Conta o download e redireciona para o instalador. O arquivo (~300 MB) é
     * entregue direto pelo servidor web, sem passar pelo PHP.
     */
    public function download(Request $request): RedirectResponse
    {
        $url = config('reviteiros.home.plugin_url');

        // Instalador ainda não enviado ao servidor: 404, sem contar
        if (! $url) {
            $arquivo = config('reviteiros.home.plugin_arquivo');
            abort_unless(is_file(public_path($arquivo)), 404);
            $url = asset($arquivo);
        }

        // Pré-checagens (HEAD) e robôs não entram na contagem
        if ($request->isMethod('GET') && ! preg_match('/bot|crawl|spider|slurp/i', (string) $request->userAgent())) {
            PluginDownload::create(['user_id' => $request->user()?->id]);
        }

        return redirect()->away($url);
    }
}
