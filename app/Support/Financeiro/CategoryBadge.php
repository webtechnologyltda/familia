<?php

namespace App\Support\Financeiro;

use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

final class CategoryBadge
{
    public static function color(?string $color): string
    {
        return preg_match('/^#[0-9a-f]{6}$/i', $color ?? '') ? $color : '#94a3b8';
    }

    public static function foreground(string $color): string
    {
        [$red, $green, $blue] = sscanf($color, '#%2x%2x%2x');
        $brightness = (0.2126 * $red + 0.7152 * $green + 0.0722 * $blue) / 255;

        return $brightness < 0.55 ? '#ffffff' : '#0f172a';
    }

    public static function render(?CategoriaLancamento $category): HtmlString
    {
        return new HtmlString(view('components.financial-category', compact('category'))->render());
    }

    public static function forEntry(Lancamento $entry, bool $showName = true): HtmlString
    {
        $entry->loadMissing(['categoria', 'items.categoria']);
        $categories = $entry->items->isEmpty()
            ? collect([$entry->categoria])
            : $entry->items->map(fn ($item) => $item->categoria)->unique(fn ($category) => $category?->getKey());

        return new HtmlString(view('filament.app.components.financial-categories', compact('categories', 'showName'))->render());
    }

    /** @param Builder<CategoriaLancamento> $query */
    public static function options(Builder $query): array
    {
        return $query->orderBy('nome')->get(['id', 'nome', 'cor', 'icone'])
            ->mapWithKeys(fn (CategoriaLancamento $category) => [$category->id => self::render($category)->toHtml()])
            ->all();
    }
}
