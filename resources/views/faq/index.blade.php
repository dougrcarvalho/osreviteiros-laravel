<x-faq.layout :title="$busca !== '' ? 'Busca' : null" :busca="$busca" :destaque="$busca === ''" :canonical="$busca === '' ? route('faq.index') : null">
    @if ($resultados !== null)
        <x-slot:head><meta name="robots" content="noindex"></x-slot:head>

        <h1 class="rv-faq-titulo">{{ $resultados->count() }} {{ $resultados->count() === 1 ? 'resultado' : 'resultados' }} para “{{ $busca }}”</h1>

        @if ($resultados->isEmpty())
            <p class="rv-vazio">Nenhum artigo encontrado. Tente outras palavras ou <a href="{{ route('faq.index') }}" class="rv-link">veja todas as coleções</a>.</p>
        @else
            <ul class="rv-faq-lista">
                @foreach ($resultados as $artigo)
                    <li>
                        <a href="{{ $artigo->urlPublica() }}">
                            <span><strong>{{ $artigo->titulo }}</strong><small>{{ $artigo->categoria->nome }}</small></span>
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    @else
        <div class="rv-faq-colecoes">
            @foreach ($categorias as $categoria)
                <a href="{{ route('faq.colecao', $categoria) }}" class="rv-faq-colecao">
                    <i class="ti {{ $categoria->icone }}" aria-hidden="true"></i>
                    <span>
                        <strong>{{ $categoria->nome }}</strong>
                        @if ($categoria->descricao)<span>{{ $categoria->descricao }}</span>@endif
                        <small>{{ $categoria->artigos_count }} {{ $categoria->artigos_count === 1 ? 'artigo' : 'artigos' }}</small>
                    </span>
                </a>
            @endforeach
        </div>
    @endif
</x-faq.layout>
