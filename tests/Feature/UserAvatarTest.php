<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Jeffgreco13\FilamentBreezy\Livewire\PersonalInfo;
use Livewire\Livewire;

it('saves, replaces and removes the authenticated user’s profile photo', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $profile = Livewire::actingAs($user)->test(PersonalInfo::class);
    foreach (['first.png', 'second.jpg'] as $name) {
        $profile->set('data.avatar_url', []);
        $profile->set('data.avatar_url', [UploadedFile::fake()->image($name)])
            ->call('submit')->assertHasNoFormErrors();
        $user->refresh();
        Storage::disk('public')->assertExists($user->avatar_url);
        expect($user->getFilamentAvatarUrl())->toBe('/storage/'.$user->avatar_url);
        if (isset($previous)) {
            expect($user->avatar_url)->not->toBe($previous);
            Storage::disk('public')->assertMissing($previous);
        }
        $previous = $user->avatar_url;
        $profile->call('submit')->assertHasNoFormErrors();
    }
    $profile->set('data.avatar_url', [])->call('submit')->assertHasNoFormErrors();
    expect($user->refresh()->getFilamentAvatarUrl())->toBeNull();
    Storage::disk('public')->assertMissing($previous);
});

it('displays each account’s avatar in its registration and before the name in the user list', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Spatie\Permission\Models\Role::findOrCreate('Super Administrador'));
    $person = User::factory()->create(['avatar_url' => 'avatars/teste/foto.jpg']);
    $url = filament()->getUserAvatarUrl($person);
    $this->actingAs($admin)->get(route('filament.admin.resources.users.edit', $person))
        ->assertOk()->assertSee($url);

    $table = Livewire::actingAs($admin)->test(App\Filament\Resources\UserResource\Pages\ListUsers::class)
        ->call('loadTable')->assertCanSeeTableRecords([$person, $admin])
        ->assertSee($url)->assertSee(filament()->getUserAvatarUrl($admin));
    expect(array_slice(array_keys($table->instance()->getTable()->getColumns()), 0, 2))->toBe(['avatar_url', 'name']);
});
