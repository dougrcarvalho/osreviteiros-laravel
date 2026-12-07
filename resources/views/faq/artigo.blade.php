<x-faq.layout :title="$artigo->titulo" :description="$artigo->resumo()" :canonical="$artigo->urlPublica()">
    <nav class="rv-faq-trilha" aria-label="Você está em">
        <a href="{{ route('faq.index') }}">Todas as coleções</a>
        <i class="ti ti-chevron-right" aria-hidden="true"></i>
        <a href="{{ route('faq.colecao', $artigo->categoria) }}">{{ $artigo->categoria->nome }}</a>
        <i class="ti ti-chevron-right" aria-hidden="true"></i>
        <span aria-current="page">{{ $artigo->titulo }}</span>
    </nav>

    <article class="rv-faq-artigo">
        <h1 class="rv-faq-titulo">{{ $artigo->titulo }}</h1>
        <p class="rv-faq-data">Atualizado em {{ $artigo->updated_at->locale('pt_BR')->isoFormat('LL') }}</p>

        <div class="rv-faq-conteudo">
            {{-- HTML escrito no painel: sanitizado antes de sair --}}
            {!! str($artigo->conteudo)->sanitizeHtml() !!}
        </div>
    </article>

    <section id="avaliacao" class="rv-faq-avaliacao">
        @if ($avaliado)
            <p>Obrigado pela sua avaliação!</p>
        @else
            <p>Respondeu à sua pergunta?</p>
            <form method="POST" action="{{ route('faq.avaliar', $artigo) }}">
                @csrf
                <button type="submit" name="util" value="1" class="rv-btn rv-btn--outline rv-btn--auto"><i class="ti ti-thumb-up"></i> Sim</button>
                <button type="submit" name="util" value="0" class="rv-btn rv-btn--outline rv-btn--auto"><i class="ti ti-thumb-down"></i> Não</button>
            </form>
        @endif
    </section>
</x-faq.layout>
