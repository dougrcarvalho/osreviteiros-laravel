@php
    $url = config('reviteiros.home.whatsapp_url');
    // Nas bibliotecas o canto é do "voltar ao topo" e a grade fica livre.
    $bibliotecas = collect(\App\Enums\TipoItem::cases())->map(fn ($t) => $t->chaveRota().'.*')->all();
@endphp
@if ($url !== '#' && ! request()->routeIs(...$bibliotecas))
    <a href="{{ $url }}" target="_blank" rel="noopener" class="rv-whatsapp"
       aria-label="{{ __('Suporte via WhatsApp') }}" title="{{ __('Suporte via WhatsApp') }}">
        {{-- SVG embutido: a home não carrega a fonte de ícones --}}
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9"></path><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1"></path></svg>
    </a>
@endif
