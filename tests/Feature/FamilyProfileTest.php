<?php

use App\Filament\Resources\CampistaResource\Pages\EditCampista;
use App\Filament\Resources\CampistaResource\Pages\ListCampistas;
use App\Models\Campista;
use App\Models\Role;
use App\Models\Tribo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

it('updates one family member in the editor and shows both members on the registration sheet', function () {
    Storage::fake('public');
    $photo = UploadedFile::fake()->image('familia.jpg')->store('foto-formulario', 'public');
    $organizer = User::factory()->create();
    $organizer->assignRole(Role::findOrCreate('Super Administrador'));
    $this->actingAs($organizer);
    $member = [
        'nome' => 'Ana Lima', 'data_nascimento' => today()->subYearsNoOverflow(34)->toDateString(), 'parentesco' => 'Mãe', 'tamanho_camiseta' => 'M',
        'toma_remedio' => false, 'tem_recomendacao' => false, 'ja_participou_retiro' => true,
    ];
    $family = Campista::create([
        'nome' => 'Lima', 'avatar_url' => $photo,
        'form_data' => [
            'familiares' => [$member, array_replace($member, ['nome' => 'Luís Lima', 'parentesco' => 'Filhos', 'data_nascimento' => null, 'Idade' => 8])],
            'telefone_contato' => '(47) 99999-1111', 'cep' => '88370-000', 'rua' => 'Rua das Flores',
            'numero' => '12', 'bairro' => 'Centro', 'cidade' => 'Navegantes', 'estado' => 'SC',
        ],
    ]);

    $editor = Livewire::test(EditCampista::class, ['record' => $family->getRouteKey()]);
    $second = array_key_last($editor->get('data.form_data.familiares'));
    $editor->set("data.form_data.familiares.$second.data_nascimento", today()->subYearsNoOverflow(9)->toDateString())->call('save')->assertHasNoFormErrors();

    $this->get("/admin/campistas/{$family->id}")->assertOk()
        ->assertSeeText('Ana Lima')->assertSeeText('34 anos')->assertSeeText('Luís Lima')
        ->assertSeeText('9 anos')->assertSeeText('Rua das Flores')->assertSeeText('Editar inscrição')
        ->assertSee('aria-label="Ampliar foto da família"', false)
        ->assertSee('<dialog class="family-sheet-photo-dialog"', false)
        ->assertSee(Storage::disk('public')->url($photo));
});

it('assigns, changes and clears the tribe directly on a family row', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('Super Administrador'));
    $family = Campista::create(['nome' => 'Lima']);
    $list = Livewire::actingAs($user)->test(ListCampistas::class)->call('loadTable');
    foreach (['Azul', 'Verde'] as $color) {
        $tribe = Tribo::create(['cor' => $color]);
        $list->call('updateTableColumnState', 'tribo_id', (string) $family->id, (string) $tribe->id);
        expect((int) $family->refresh()->tribo_id)->toBe($tribe->id);
    }

    $list->call('updateTableColumnState', 'tribo_id', (string) $family->id, '999999');
    expect((int) $family->refresh()->tribo_id)->toBe($tribe->id);
    $list->call('updateTableColumnState', 'tribo_id', (string) $family->id, '');
    expect($family->refresh()->tribo_id)->toBeNull();
});

it('keeps the tribe read-only for users who may only list families', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('view_any_campista'));
    $family = Campista::create(['nome' => 'Lima']);
    $tribe = Tribo::create(['cor' => 'Azul']);

    Livewire::actingAs($user)->test(ListCampistas::class)->call('loadTable')
        ->assertCanSeeTableRecords([$family])
        ->call('updateTableColumnState', 'tribo_id', (string) $family->id, (string) $tribe->id);
    expect($family->refresh()->tribo_id)->toBeNull();
});
