@php
    $showName = $showName ?? false;
    $category = $showName ? $getRecord()->categoria : $getRecord();
@endphp

<div style="display:flex; align-items:center; gap:.625rem; padding:.5rem 1rem;">
    @if ($category)
        @php
            $color = preg_match('/^#[a-f0-9]{6}$/i', $category->cor ?? '') ? $category->cor : '#94a3b8';
            [$r, $g, $b] = sscanf($color, '#%2x%2x%2x');
            $foreground = (.2126 * $r + .7152 * $g + .0722 * $b) < 140 ? '#ffffff' : '#0f172a';
        @endphp
        <span title="{{ $category->nome }}" aria-hidden="true"
            style="display:inline-grid; place-items:center; width:2rem; height:2rem; flex:none; border-radius:.5rem; background-color:{{ $color }}; color:{{ $foreground }};">
            @svg(\App\Support\IconCatalog::resolve($category->icone), '', ['style' => 'width:1.125rem;height:1.125rem'])
        </span>
        @if ($showName)
            <span>{{ $category->nome }}</span>
        @endif
    @else
        <span>Sem categoria</span>
    @endif
</div>
