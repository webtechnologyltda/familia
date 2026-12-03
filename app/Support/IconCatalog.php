<?php

namespace App\Support;

use Illuminate\Support\Str;

class IconCatalog
{
    /** @return array<string, string> Blade icon identifiers mapped to their display names. */
    public static function all(): array
    {
        return trans('icon_labels', locale: 'pt_BR');
    }

    public static function resolve(?string $icon): string
    {
        return isset(self::all()[$icon]) ? $icon : 'heroicon-o-tag';
    }

    public static function label(?string $icon): string
    {
        return self::all()[$icon] ?? 'Sem ícone';
    }

    /** @return array<string, string> */
    public static function search(string $query): array
    {
        $query = Str::lower(Str::ascii(trim($query)));

        if ($query === '') {
            return self::all();
        }

        $words = static fn (string $text): array => preg_split('/[^a-z0-9]+/', $text, flags: PREG_SPLIT_NO_EMPTY);
        $tokens = $words($query);
        $dictionary = trans('icon_search', locale: 'pt_BR');

        return array_filter(self::all(), static function (string $label, string $id) use ($query, $tokens, $dictionary, $words): bool {
            $name = Str::lower(Str::ascii($label));
            if (str_contains($name, $query)) {
                return true;
            }

            $slug = Str::after($id, '-');
            foreach ((array) ($dictionary[$query] ?? []) as $alias) {
                if (in_array($alias, $words($slug), true) || $alias === $slug) {
                    return true;
                }
            }

            $keywords = $words($name.' '.$id);
            foreach ($tokens as $token) {
                $alternatives = [$token, ...(array) ($dictionary[$token] ?? [])];
                if (! array_any($alternatives, static fn ($term) => array_any($keywords, static fn ($word) => str_starts_with($word, $term)))) {
                    return false;
                }
            }

            return $tokens !== [];
        }, ARRAY_FILTER_USE_BOTH);
    }
}
