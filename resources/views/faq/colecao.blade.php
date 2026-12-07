<x-faq.layout :title="$categoria->nome" :description="$categoria->descricao" :canonical="route('faq.colecao', $categoria)">
    <nav class="rv-faq-trilha" aria-label="Você está em">
        <a href="{{ route('faq.index') }}">Todas as coleções</a>
        <i class="ti ti-chevron-right" aria-hidden="true"></i>
        <span aria-current="page">{{ $categoria->nome }}</span>
    </nav>

    <h1 class="rv-faq-titulo">{{ $categoria->nome }}</h1>
    @if ($categoria->descricao)<p>{{ $categoria->descricao }}</p>@endif

    @if ($artigos->isEmpty())
        <p class="rv-vazio">Ainda não há artigos nesta coleção.</p>
    @else
        <ul class="rv-faq-lista">
            @foreach ($artigos as $artigo)
                <li>
                    <a href="{{ $artigo->urlPublica() }}">
                        <strong>{{ $artigo->titulo }}</strong>
                        <i class="ti ti-chevron-right"></i>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-faq.layout>
