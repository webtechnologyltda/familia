<?php

use App\Filament\Resources\CampistaResource\Pages\ListCampistas;
use App\Models\Campista;
use App\Models\Lancamento;
use App\Models\User;
use App\Support\Campistas\FamilyMemberRole;
use Database\Seeders\FamilyRegistrationDemoSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('populates fifty varied family sheets without duplicating or modifying existing registrations', function () {
    $disk = Storage::fake('public');
    $existing = Campista::create(['nome' => 'Cadastro existente']);
    $this->seed(FamilyRegistrationDemoSeeder::class);
    $this->seed(FamilyRegistrationDemoSeeder::class);

    $families = Campista::query()->whereIn('submission_key', array_map(
        FamilyRegistrationDemoSeeder::submissionKey(...),
        range(1, 50),
    ))->get();

    expect($existing->fresh()->nome)->toBe('Cadastro existente')
        ->and(Campista::count())->toBe(51)
        ->and($families)->toHaveCount(50)
        ->and($families->map(fn (Campista $family) => count($family->form_data['familiares']))->unique()->sort()->values()->all())->toBe(range(2, 7))
        ->and(Lancamento::count())->toBe(45);

    $members = $families->flatMap(fn (Campista $family) => $family->form_data['familiares']);
    expect($members->pluck('sexo')->unique()->sort()->values()->all())->toBe(['F', 'M'])
        ->and($members->where('parentesco', FamilyMemberRole::REGISTRANT))->toHaveCount(50)
        ->and($families->whereNull('avatar_url'))->toHaveCount(5)
        ->and($families->filter(fn (Campista $family) => $family->avatar_url && $disk->exists($family->avatar_url)))->toHaveCount(40)
        ->and($families->filter(fn (Campista $family) => $family->avatar_url && ! $disk->exists($family->avatar_url)))->toHaveCount(5);

    $administrator = User::factory()->create()->assignRole('Super Administrador');
    Livewire::actingAs($administrator)->test(ListCampistas::class)->call('loadTable')
        ->searchTable('Simulação 04')->assertSee(asset('img/familia-padrao.svg'), false)
        ->searchTable('Simulação 07')->assertSee(asset('img/familia-padrao.svg'), false);
});
