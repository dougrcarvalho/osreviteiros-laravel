<?php

namespace App\Http\Controllers;

use App\Models\FaqArtigo;
use App\Models\FaqCategoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Central de ajuda (subdomínio FAQ), só em português */
class FaqController extends Controller
{
    public function index(Request $request): View
    {
        $busca = mb_substr(trim((string) $request->string('q')), 0, 100);

        return view('faq.index', [
            'busca'      => $busca,
            'resultados' => $busca === '' ? null : FaqArtigo::visiveis()->buscar($busca)->with('categoria')->orderBy('titulo')->limit(50)->get(),
            'categorias' => $busca !== '' ? collect() : FaqCategoria::ativas()
                ->withCount(['artigos' => fn ($query) => $query->where('publicado', true)])
                ->get()
                ->where('artigos_count', '>', 0),
        ]);
    }

    public function colecao(FaqCategoria $categoria): View
    {
        abort_unless($categoria->ativa, 404);

        return view('faq.colecao', [
            'categoria' => $categoria,
            'artigos'   => $categoria->artigos()->where('publicado', true)->orderBy('ordem')->orderBy('titulo')->get(),
        ]);
    }

    public function artigo(FaqArtigo $artigo): View
    {
        $this->exigirVisivel($artigo);

        return view('faq.artigo', [
            'artigo'   => $artigo,
            'avaliado' => session()->has("faq_avaliado.{$artigo->id}"),
        ]);
    }

    /** "Respondeu à sua pergunta?" — um voto por artigo em cada sessão */
    public function avaliar(Request $request, FaqArtigo $artigo): RedirectResponse
    {
        $this->exigirVisivel($artigo);

        $util = $request->validate(['util' => ['required', 'boolean']])['util'];
        $chave = "faq_avaliado.{$artigo->id}";

        if (! $request->session()->has($chave)) {
            // Direto na query: voto não muda a data de atualização nem entra na auditoria
            FaqArtigo::whereKey($artigo->id)->toBase()->increment($util ? 'votos_sim' : 'votos_nao');
            $request->session()->put($chave, true);
        }

        return redirect()->to($artigo->urlPublica().'#avaliacao');
    }

    private function exigirVisivel(FaqArtigo $artigo): void
    {
        abort_unless($artigo->publicado && $artigo->categoria->ativa, 404);
    }
}
