@props(['category', 'showName' => true])

@if ($category || ! $showName)
    @php
        $label = $category?->nome ?? 'Sem categoria';
        $color = \App\Support\Financeiro\CategoryBadge::color($category?->cor);
        $foreground = \App\Support\Financeiro\CategoryBadge::foreground($color);
        $tileSize = $showName ? '1.75rem' : '2.25rem';
        $iconSize = $showName ? '1rem' : '1.375rem';
    @endphp
    <span style="display:inline-flex;align-items:center;gap:.45rem;max-width:100%;text-align:start;">
        <span aria-hidden="true"
            @if ($showName)
                title="{{ $label }}"
            @else
                x-tooltip="{ content: @js($label), theme: $store.theme }"
            @endif
            style="display:inline-grid;place-items:center;width:{{ $tileSize }};height:{{ $tileSize }};flex:none;border-radius:{{ $showName ? '.375rem' : '.5rem' }};background-color:{{ $color }};color:{{ $foreground }};">
            @svg(\App\Support\IconCatalog::resolve($category?->icone), '', ['style' => "width:{$iconSize};height:{$iconSize}"])
        </span>
        <span @class(['fi-sr-only' => ! $showName])>{{ $label }}</span>
    </span>
@else
    <span>Sem categoria</span>
@endif
