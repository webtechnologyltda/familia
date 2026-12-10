<?php

use App\Actions\Reports\ExportFamilyReportHtmlAction;
use App\Filament\Resources\CampistaResource;
use App\Filament\Resources\CampistaResource\Pages\ListCampistas;
use App\Filament\Resources\EquipeTrabalhoResource;
use App\Models\Campista;
use App\Models\EquipeTrabalho;
use App\Models\User;
use App\Support\Contact\WhatsApp;
use App\Support\Reports\FamilyReportType;
use Livewire\Livewire;

it('formats national and explicit international phone numbers for WhatsApp', function (mixed $phone, ?string $link) {
    expect(WhatsApp::url($phone))->toBe($link);
})->with([
    ['(47) 90000-1234', 'https://wa.me/5547900001234'],
    ['+55 (47) 3342-8987', 'https://wa.me/554733428987'],
    ['+351 912 345 678', 'https://wa.me/351912345678'],
    ['0055-47-90000-1234', 'https://wa.me/5547900001234'],
    ['90000-1234', null],
    ['(47) 90000-1234 ramal 12', null],
    [null, null],
]);

it('links primary and secondary registration phones in views and previews without altering exports', function () {
    $user = User::factory()->create()->assignRole('Super Administrador');
    $data = [
        'telefone_contato' => '',
        'telefone_campista' => '(47) 90000-1234',
        'telefone_reponsavel' => '+55 (47) 3342-8987',
    ];
    $family = Campista::create(['nome' => 'Silva', 'form_data' => $data]);
    $team = EquipeTrabalho::create(['nome' => 'Oliveira', 'form_data' => $data]);
    $primary = 'href="https://wa.me/5547900001234"';
    $secondary = 'href="https://wa.me/554733428987"';
    $this->actingAs($user);

    $this->get(CampistaResource::getUrl('view', ['record' => $family]))->assertOk()
        ->assertSee($primary, false)->assertSee($secondary, false);
    Livewire::test(ListCampistas::class)->call('loadTable')
        ->assertSee($primary, false)->assertSee($secondary, false);
    $this->get(EquipeTrabalhoResource::getUrl('view', ['record' => $team]))->assertOk()
        ->assertSee($primary, false)->assertSee($secondary, false);
    $this->get('/admin/relatorios/previa/contatos')->assertOk()
        ->assertSee($primary, false)->assertSee($secondary, false);

    expect(app(ExportFamilyReportHtmlAction::class)->output(FamilyReportType::Contacts, [], $user))
        ->not->toContain('https://wa.me/');
});
