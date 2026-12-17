@props(['title' => null, 'description' => null, 'canonical' => null, 'busca' => '', 'destaque' => false])
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-rastreamento.head />

    <title>{{ $title ? $title.' | ' : '' }}Central de ajuda Os Reviteiros</title>
    <meta name="description" content="{{ $description ?: 'Respostas sobre o plugin Os Reviteiros para Revit, planos, conta e pagamentos.' }}">
    @if ($canonical)<link rel="canonical" href="{{ $canonical }}">@endif
    {{ $head ?? '' }}

    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css">

    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen flex flex-col">
    <x-rastreamento.corpo />
    <a href="#conteudo" class="sr-only focus:not-sr-only">Ir para o conteúdo</a>

    <header class="rv-faq-topo">
        <div class="rv-faq-largura">
            <div class="rv-faq-topo__linha">
                <a href="{{ route('faq.index') }}" class="rv-faq-topo__marca">
                    <img src="{{ asset('images/logo.png') }}" alt="Os Reviteiros" class="rv-logo">
                    <span>Central de ajuda</span>
                </a>
                <a href="{{ config('app.url') }}" class="rv-link">Ir para o site <i class="ti ti-external-link"></i></a>
            </div>

            @if ($destaque)
                <h1 class="rv-faq-topo__titulo">Encontre rapidamente respostas para suas dúvidas.</h1>
            @endif

            <form action="{{ route('faq.index') }}" method="GET" role="search" class="rv-busca">
                <input type="search" name="q" value="{{ $busca }}" maxlength="100" class="rv-busca__input" placeholder="Pesquisar artigos..." aria-label="Pesquisar artigos">
                <button type="submit" class="rv-busca__btn" aria-label="Pesquisar"><i class="ti ti-search"></i></button>
            </form>
        </div>
    </header>

    <main id="conteudo" class="flex-1">
        <div class="rv-faq-largura rv-page">
            {{ $slot }}
        </div>
    </main>

    <footer class="rv-footer">
        <div class="rv-faq-largura">
            <p>Não encontrou o que precisava?
                @if (config('reviteiros.home.whatsapp_url') !== '#')
                    <a href="{{ config('reviteiros.home.whatsapp_url') }}" class="underline">Fale pelo WhatsApp</a> ou escreva
                @else
                    Escreva
                @endif
                para <a href="mailto:{{ config('reviteiros.faq_central.email_suporte') }}" class="underline">{{ config('reviteiros.faq_central.email_suporte') }}</a>.</p>
            <p>© {{ date('Y') }} Os Reviteiros</p>
        </div>
    </footer>

    <x-whatsapp-flutuante />

    <x-rastreamento.rodape />
</body>
</html>
