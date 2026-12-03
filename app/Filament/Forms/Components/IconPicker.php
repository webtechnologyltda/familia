<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Concerns\HasPlaceholder;
use Filament\Forms\Components\Field;

class IconPicker extends Field
{
    use HasPlaceholder;

    protected string $view = 'filament.forms.components.icon-picker';
}
