@props(['category', 'showName' => true])

@if ($category || ! $showName)
    @php
        $label = $category?->nome ?? 'Sem categoria';
        $color = \App\Support\Financeiro\CategoryBadge::color($category?->cor);
        $foreground = \App\Support\Financeiro\CategoryBadge::foreground($color);
    @endphp
    <span style="display:inline-flex;align-items:center;gap:.45rem;max-width:100%;text-align:start;">
        <span aria-hidden="true"
            @if ($showName)
                title="{{ $label }}"
            @else
                x-tooltip="{ content: @js($label), theme: $store.theme }"
            @endif
            style="display:inline-grid;place-items:center;width:1.75rem;height:1.75rem;flex:none;border-radius:.375rem;background-color:{{ $color }};color:{{ $foreground }};">
            @svg(\App\Support\IconCatalog::resolve($category?->icone), '', ['style' => 'width:1rem;height:1rem'])
        </span>
        <span @class(['fi-sr-only' => ! $showName])>{{ $label }}</span>
    </span>
@else
    <span>Sem categoria</span>
@endif
