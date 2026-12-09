<?php

use App\Filament\Auth\Register;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('redirects to setup once and permanently closes public registration after creating the administrator', function () {
    $this->get('/admin/login')->assertRedirect('/admin/register');
    $this->get('/admin/register')->assertOk()->assertSeeText('Cadastre o primeiro administrador');

    Livewire::test(Register::class)
        ->fillForm([
            'name' => 'Primeiro Administrador',
            'email' => 'admin@example.test',
            'password' => 'Senha-forte-123',
            'passwordConfirmation' => 'Senha-forte-123',
        ])
        ->call('register')->assertHasNoErrors();

    $user = User::sole();
    expect($user->hasRole('Super Administrador'))->toBeTrue()
        ->and(Hash::check('Senha-forte-123', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
    auth()->logout();

    $this->get('/admin/register')->assertNotFound();
    $user->delete();
    $this->get('/admin/register')->assertNotFound();
    $this->get('/admin/login')->assertOk()->assertDontSee('/admin/register');
});

it('blocks setup and stale registration forms once any user exists', function () {
    $form = Livewire::test(Register::class)->fillForm([
        'name' => 'Segunda Conta',
        'email' => 'second@example.test',
        'password' => 'Senha-forte-456',
        'passwordConfirmation' => 'Senha-forte-456',
    ]);

    User::factory()->create();

    $this->get('/admin/login')->assertOk()->assertDontSee('/admin/register');
    $this->get('/admin/register')->assertNotFound();
    $form->call('register')->assertNotFound();
    expect(User::count())->toBe(1);
});
