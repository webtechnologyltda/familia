<?php

namespace App\Filament\Forms;

use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Enums\IconSize;
use Filament\Support\View\ComponentAttributeBag;
use Filament\Tables\View\Components\Columns\IconColumnComponent\IconComponent;

use function Filament\Support\generate_icon_html;

final class EnumSelectOptions
{
    /**
     * @param  class-string<BackedEnum&HasIcon&HasLabel>|list<BackedEnum&HasIcon&HasLabel>  $options
     */
    public static function apply(Select $select, string|array $options): Select
    {
        $cases = is_string($options) ? $options::cases() : $options;

        return $select->native(false)->allowHtml()->options(function () use ($cases): array {
            $labels = [];

            foreach ($cases as $case) {
                $label = e($case->getLabel() ?? $case->name);
                $attributes = new ComponentAttributeBag([
                    'aria-hidden' => 'true',
                    'style' => 'width:1rem;height:1rem;flex:none',
                ]);
                if ($case instanceof HasColor) {
                    $attributes = $attributes->color(IconComponent::class, $case->getColor())
                        ->style('color:var(--text,currentColor)');
                }
                $icon = generate_icon_html($case->getIcon(), attributes: $attributes, size: IconSize::Small);

                $labels[$case->value] = $icon === null ? $label
                    : '<span style="display:inline-flex;align-items:center;gap:.45rem;vertical-align:middle">'
                    .$icon->toHtml()
                    .'<span>'.$label.'</span></span>';
            }

            return $labels;
        });
    }
}
