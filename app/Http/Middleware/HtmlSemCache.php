<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Páginas HTML sempre revalidam no servidor. Assim, depois de um deploy, até o
 * navegador embutido do plugin do Revit (WebView2) busca o HTML novo — que aponta
 * para os assets com hash novo (Vite) — sem precisar de hard refresh.
 */
class HtmlSemCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
