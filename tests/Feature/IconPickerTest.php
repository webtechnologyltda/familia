<?php

use App\Livewire\IconPickerModal;
use App\Support\IconCatalog;
use Filament\Support\Icons\Heroicon;
use Livewire\Livewire;

it('renders every curated icon and retains previously selectable Heroicons', function () {
    $catalog = IconCatalog::all();
    foreach ($catalog as $id => $label) {
        expect(svg($id)->toHtml())->toContain('<svg')
            ->and($label)->not->toBe($id);
    }

    foreach (Heroicon::cases() as $icon) {
        if (str_starts_with($icon->value, 'o-')) {
            expect($catalog)->toHaveKey('heroicon-'.$icon->value);
        }
    }
});

it('finds Portuguese labels and synonyms and stores the selected Blade identifier', function () {
    Livewire::test(IconPickerModal::class, ['statePath' => 'data.icone'])
        ->set('search', 'CRACHA DE IDENTIFICACAO')->assertSeeText('Crachá de identificação')
        ->set('search', 'primeiros socorros')->assertSeeText('Primeiros socorros')
        ->set('search', 'remédio')->assertSeeText('Medicamento')
        ->call('select', 'lucide-pill')
        ->assertDispatched('icon-picker-selected-'.IconPickerModal::eventToken('data.icone'), icon: 'lucide-pill');
});
