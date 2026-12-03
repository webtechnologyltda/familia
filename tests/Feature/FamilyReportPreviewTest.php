<?php

use App\Actions\Reports\EnsureReportExportAction;
use App\Models\Campista;
use App\Models\Tribo;
use App\Models\User;
use App\Support\Reports\FamilyReportType;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('applies tribe and pending attendance to both the preview and the queued document', function (bool $multiple) {
    Storage::fake('local');
    $user = User::factory()->create();
    $user->assignRole(Role::create(['name' => 'Super Administrador']));
    $tribe = Tribo::create(['cor' => 'Verde']);
    Campista::create(['nome' => 'Família selecionada', 'tribo_id' => $tribe->id, 'presenca' => false]);
    Campista::create(['nome' => 'Família presente', 'tribo_id' => $tribe->id, 'presenca' => true]);
    Campista::create(['nome' => 'Família sem tribo', 'presenca' => false]);

    $otherTribe = Tribo::create(['cor' => 'Azul']);
    Campista::create(['nome' => 'Família azul', 'tribo_id' => $otherTribe->id, 'presenca' => false]);

    $filters = ['tribo_id' => $multiple ? [$tribe->id, $otherTribe->id] : $tribe->id, 'presenca' => '0'];
    $preview = $this->actingAs($user)->get(route('admin.reports.preview', ['type' => FamilyReportType::Families] + $filters))
        ->assertOk()->assertSeeText('Família selecionada')
        ->assertDontSeeText('Família presente')->assertDontSeeText('Família sem tribo');

    $export = app(EnsureReportExportAction::class)->execute($user, FamilyReportType::Families, $filters);
    $document = Storage::disk('local')->get($export->file_path);
    expect(str_contains($preview->getContent(), 'Família azul'))->toBe($multiple);
    expect(str_contains($document, 'Família azul'))->toBe($multiple);
    expect($document)
        ->toContain('Família selecionada')->not->toContain('Família presente', 'Família sem tribo');
})->with([false, true]);

it('requires additional permission to open a health or financial preview directly', function (FamilyReportType $type) {
    $user = User::factory()->create();
    $user->assignRole(Role::create(['name' => 'Coordenação']));
    $user->givePermissionTo(Permission::create(['name' => 'export_campista']));
    $this->actingAs($user)->get(route('admin.reports.preview', $type))->assertForbidden();
})->with([FamilyReportType::Health, FamilyReportType::Accountability]);
