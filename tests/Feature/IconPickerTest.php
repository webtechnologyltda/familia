<?php

use App\Filament\Resources\CategoriaLancamentoResource\Pages\EditCategoriaLancamento;
use App\Filament\Resources\CategoriaLancamentoResource\Pages\ListCategoriaLancamentos;
use App\Livewire\IconPickerModal;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Models\User;
use App\Support\Financeiro\CategoryBadge;
use App\Support\IconCatalog;
use Filament\Support\Icons\Heroicon;
use Livewire\Livewire;

it('matches the preview contrast in category tables, ledger entries and options', function (string $background, string $foreground) {
    $this->actingAs(User::factory()->create()->assignRole('Financeiro'));
    $category = CategoriaLancamento::factory()->create(['cor' => $background, 'icone' => 'heroicon-o-ticket']);
    $style = "background-color:{$background};color:{$foreground};";

    Livewire::test(EditCategoriaLancamento::class, ['record' => $category->id])
        ->assertSee($style, false);
    Livewire::test(ListCategoriaLancamentos::class)
        ->assertSee($style, false);

    $entry = (new Lancamento)->setRelation('categoria', $category)->setRelation('items', collect());
    expect(CategoryBadge::forEntry($entry, showName: false)->toHtml())->toContain($style)
        ->and(CategoryBadge::render($category)->toHtml())->toContain($style);
})->with([
    'orange ticket' => ['#f46b12', '#ffffff'],
    'dark background' => ['#111827', '#ffffff'],
    'light background' => ['#fef3c7', '#0f172a'],
]);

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
