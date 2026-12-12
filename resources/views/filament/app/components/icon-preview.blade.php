@php
    use App\Support\Financeiro\CategoryBadge;
    use App\Support\IconCatalog;

    $color = CategoryBadge::color($currentColor);
    $foreground = CategoryBadge::foreground($color);
@endphp

<div class="fi-category-icon-preview">
    <div class="fi-category-icon-preview-wrap">
        <span class="fi-category-icon-preview-label">Pré-visualização</span>
        <div class="fi-category-icon-preview-tile" style="background-color:{{ $color }};color:{{ $foreground }};">
            @if (filled($currentIcon))
                @svg(IconCatalog::resolve($currentIcon), '', ['style' => 'width: 1.5rem; height: 1.5rem;'])
            @else
                <span class="fi-category-icon-preview-empty">?</span>
            @endif
        </div>
        <span class="fi-category-icon-preview-meta">{{ IconCatalog::label($currentIcon) }}</span>
    </div>
</div>

@once
    <style>
        [x-cloak] { display: none !important; }

        .fi-category-icon-preview {
            display: flex;
            justify-content: center;
            padding: 0.5rem 0 1rem;
        }
        .fi-category-icon-preview-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }
        .fi-category-icon-preview-label {
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--ac-text-3, #94a3b8);
        }
        .fi-category-icon-preview-tile {
            width: 3.5rem;
            height: 3.5rem;
            border-radius: 0.75rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 150ms ease, color 150ms ease;
            box-shadow: 0 1px 2px rgb(0 0 0 / 0.08);
        }
        .fi-category-icon-preview-empty {
            font-size: 1.25rem;
            font-weight: 700;
            opacity: 0.6;
        }
        .fi-category-icon-preview-meta {
            font-size: 0.75rem;
            color: var(--ac-text-3, #94a3b8);
        }
    </style>
@endonce
