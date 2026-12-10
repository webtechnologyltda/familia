@props(['value', 'fallback' => 'Não informado'])

@if ($value)
    <x-filament::badge :icon="$value->getIcon()" :color="$value->getColor()">
        {{ $value->getLabel() }}
    </x-filament::badge>
@else
    {{ $fallback }}
@endif
