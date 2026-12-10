<?php

use App\Filament\Resources\CampistaResource\Pages\EditCampista;
use App\Filament\Resources\CampistaResource\Pages\ViewCampista;
use App\Models\Campista;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('replaces the family photo from the registration sheet', function () {
    Storage::fake('public');
    $oldPhoto = UploadedFile::fake()->image('old.jpg')->store('foto-formulario', 'public');
    $members = ['familiares' => [['nome' => 'Ana']]];
    $family = Campista::create(['nome' => 'Lima', 'avatar_url' => $oldPhoto, 'form_data' => $members]);
    $organizer = User::factory()->create()->assignRole('Super Administrador');

    $sheet = Livewire::actingAs($organizer)->test(ViewCampista::class, ['record' => $family->getRouteKey()]);
    $sheet->mountAction('replaceFamilyPhoto')
        ->assertSchemaStateSet(['avatar_url' => null])
        ->set('mountedActions.0.data.avatar_url', [UploadedFile::fake()->image('new.png')])
        ->callMountedAction()->assertHasNoFormErrors();

    $family->refresh();
    expect($family->avatar_url)->toStartWith('foto-formulario/')->not->toBe($oldPhoto)
        ->and($family->form_data)->toBe($members);
    Storage::disk('public')->assertExists([$oldPhoto, $family->avatar_url]);
    $sheet->assertSee(basename($family->avatar_url));
});

it('does not allow a reader to replace a family photo', function () {
    Storage::fake('public');
    $family = Campista::create(['nome' => 'Lima', 'avatar_url' => 'foto-formulario/old.jpg']);
    $reader = User::factory()->create()->assignRole('Enfermaria');

    Livewire::actingAs($reader)->test(ViewCampista::class, ['record' => $family->getRouteKey()])
        ->assertActionHidden('replaceFamilyPhoto')
        ->call('mountAction', 'replaceFamilyPhoto')
        ->assertActionNotMounted('replaceFamilyPhoto');

    expect($family->fresh()->avatar_url)->toBe('foto-formulario/old.jpg');
});

it('keeps unsaved form changes when replacing the photo from the editor', function () {
    Storage::fake('public');
    $family = Campista::create(['nome' => 'Lima']);
    $organizer = User::factory()->create()->assignRole('Super Administrador');

    Livewire::actingAs($organizer)->test(EditCampista::class, ['record' => $family->getRouteKey()])
        ->set('data.nome', 'Lima atualizado')
        ->mountAction('replaceFamilyPhoto')
        ->set('mountedActions.0.data.avatar_url', [UploadedFile::fake()->image('new.jpg')])
        ->callMountedAction()->assertHasNoFormErrors()
        ->assertSet('data.nome', 'Lima atualizado');

    $family->refresh();
    expect($family->nome)->toBe('Lima')->and($family->avatar_url)->toStartWith('foto-formulario/');
    Storage::disk('public')->assertExists($family->avatar_url);
});
