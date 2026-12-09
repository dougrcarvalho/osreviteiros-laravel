<?php

use App\Enums\TipoItem;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContaController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\FabricanteController;
use App\Http\Controllers\FamiliaController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\FavoritoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PluginController;
use App\Models\Familia;
use App\Support\UrlListagem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Central de ajuda (subdomínio). Precisa vir antes das rotas sem domínio, que também casariam com "/"
Route::domain(config('reviteiros.faq_central.dominio'))->group(function () {
    Route::get('/', [FaqController::class, 'index'])->name('faq.index');
    Route::get('/colecoes/{categoria}', [FaqController::class, 'colecao'])->name('faq.colecao');
    Route::get('/artigos/{artigo}', [FaqController::class, 'artigo'])->name('faq.artigo');
    Route::post('/artigos/{artigo}/avaliacao', [FaqController::class, 'avaliar'])
        ->middleware('throttle:10,1')
        ->name('faq.avaliar');
});

Route::get('/', [HomeController::class, 'index'])->name('home');

// Bibliotecas: /familias-revit, /texturas-revit-bim, /projetos-prontos-revit-bim
// Paginação SEO: /{biblioteca}/page/{n}/ (o infinite scroll atualiza a URL conforme a rolagem)
foreach (TipoItem::cases() as $tipo) {
    $segmento = $tipo->segmento();

    Route::get("/{$segmento}", [FamiliaController::class, 'index'])
        ->defaults('biblioteca', $tipo->value)
        ->name($tipo->rotaIndex());

    Route::get("/{$segmento}/page/{pagina}", [FamiliaController::class, 'index'])
        ->whereNumber('pagina')
        ->defaults('biblioteca', $tipo->value)
        ->name($tipo->rotaPagina());

    Route::get("/{$segmento}/{familia}", [FamiliaController::class, 'show'])
        ->defaults('biblioteca', $segmento)
        ->middleware(\App\Http\Middleware\HtmlSemCache::class)
        ->name($tipo->rotaShow());

    // URLs anteriores (/familias, /texturas, /projetos) → 301 mantendo a query
    $antigo = $tipo->segmentoAntigo();
    Route::get("/{$antigo}", fn (Request $request) => redirect()->to(
        UrlListagem::pagina(route($tipo->rotaIndex()), 1, $request->query()), 301
    ));
    Route::get("/{$antigo}/{slug}", fn (string $slug) => redirect()->to(route($tipo->rotaShow(), $slug), 301));

    // URL anterior da biblioteca (/familias-revit → /acessar-familias-revit-bim), mantendo query, página e item
    if ($legado = $tipo->segmentoLegado()) {
        Route::get("/{$legado}", fn (Request $request) => redirect()->to(
            UrlListagem::pagina(route($tipo->rotaIndex()), 1, $request->query()), 301
        ));
        Route::get("/{$legado}/page/{pagina}", fn (Request $request, int $pagina) => redirect()->to(
            UrlListagem::pagina(route($tipo->rotaIndex()), $pagina, $request->query()), 301
        ))->whereNumber('pagina');
        Route::get("/{$legado}/{slug}", function (string $slug) {
            $item = Familia::where('slug', $slug)->firstOrFail();

            return redirect()->to($item->urlPublica(), 301);
        });
    }
}

// Favoritos (só logado): página própria + botão de coração
Route::middleware('auth')->group(function () {
    Route::get('/favoritos', [FavoritoController::class, 'index'])->name('favoritos.index');
    Route::post('/favoritos/{familia:id}', [FavoritoController::class, 'alternar'])
        ->middleware('throttle:60,1')
        ->name('favoritos.alternar');
});

// Área do aluno/assinante
Route::middleware('auth')->prefix('minha-conta')->group(function () {
    Route::get('/', [ContaController::class, 'perfil'])->name('conta.perfil');
    Route::put('/', [ContaController::class, 'atualizarPerfil'])->name('conta.perfil.atualizar');
    Route::get('/plano', [ContaController::class, 'plano'])->name('conta.plano');
    Route::post('/plano/cancelamento', [ContaController::class, 'solicitarCancelamento'])->middleware('throttle:10,1')->name('conta.cancelamento');
    Route::delete('/plano/cancelamento', [ContaController::class, 'desfazerCancelamento'])->name('conta.cancelamento.desfazer');
    Route::get('/historico', [ContaController::class, 'historico'])->name('conta.historico');
});

// Instalador do plugin do Revit (público; conta o download)
Route::get('/plugin/download', [PluginController::class, 'download'])
    ->middleware('throttle:20,1')
    ->name('plugin.download');

// Download (qualquer tipo de item; devolve o arquivo/link só se o plano permitir)
Route::post('/familias/{familia:id}/download', [DownloadController::class, 'download'])
    ->middleware('throttle:30,1')
    ->name('familias.download');

// Arquivos enviados pelo painel (link salvo na família; confere o plano)
Route::get('/arquivos/{path}', [DownloadController::class, 'arquivo'])
    ->where('path', '.*')
    ->middleware('throttle:30,1')
    ->name('arquivos.download');

// Retorno do checkout da Hotmart (página de obrigado)
Route::view('/obrigado', 'obrigado')->name('obrigado');

// Fabricantes / marcas
Route::get('/fabricantes', [FabricanteController::class, 'index'])->name('fabricantes.index');
Route::get('/fabricantes/{fabricante}', [FabricanteController::class, 'show'])->name('fabricantes.show');
Route::get('/fabricantes/{fabricante}/page/{pagina}', [FabricanteController::class, 'show'])->whereNumber('pagina')->name('fabricantes.pagina');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/cadastro', [AuthController::class, 'showRegister'])->name('cadastro');
    Route::post('/cadastro', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Redefinição de senha: também para quem já está logado (Minha conta → Alterar minha senha)
Route::get('/esqueci-senha', [PasswordResetController::class, 'showForgot'])->name('password.request');
Route::post('/esqueci-senha', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/redefinir-senha/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
Route::post('/redefinir-senha', [PasswordResetController::class, 'reset'])->name('password.update');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
