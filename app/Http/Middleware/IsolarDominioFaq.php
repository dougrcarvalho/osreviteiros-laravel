<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * O subdomínio do FAQ é o mesmo app do site. Sem isto, todas as páginas do site
 * principal também responderiam nele (conteúdo duplicado): qualquer caminho que não
 * seja da central volta para o domínio principal.
 */
class IsolarDominioFaq
{
    private const CAMINHOS = ['/', 'artigos/*', 'colecoes/*', 'up'];

    public function handle(Request $request, Closure $next): Response
    {
        if (strcasecmp($request->getHost(), config('reviteiros.faq_central.dominio')) !== 0 || $request->is(...self::CAMINHOS)) {
            return $next($request);
        }

        abort_unless($request->isMethodSafe(), 404);

        return redirect()->away(rtrim(config('app.url'), '/').$request->getRequestUri(), 301);
    }
}
