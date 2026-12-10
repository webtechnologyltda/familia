<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('financeiro:conciliar-recebimentos-cartao')->daily()->withoutOverlapping();

Schedule::command('horizon:snapshot')
    ->everyFiveMinutes()
    ->when(fn (): bool => config('queue.default') === 'redis')
    ->onOneServer()
    ->withoutOverlapping();

Artisan::command('familia:administrador {email}', function (string $email) {
    $user = User::where('email', $email)->firstOrFail();
    $user->assignRole(Role::findOrCreate('Super Administrador', 'web'));
    $this->info("Acesso administrativo concedido a {$user->email}.");
})->purpose('Conceder acesso administrativo a um usuário já cadastrado');
