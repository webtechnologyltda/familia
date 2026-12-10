<?php

use App\Actions\DeleteFamilyRegistration;
use App\Jobs\SendNewRegistrationNotification;
use App\Models\Campista;
use App\Models\EquipeTrabalho;
use App\Models\User;

it('removes only the notifications for the deleted registration and ignores a delayed retry', function () {
    $user = User::factory()->create();
    $family = Campista::create(['nome' => 'Silva']);
    $team = EquipeTrabalho::create(['nome' => 'Silva']);
    expect($family->id)->toBe($team->id);

    $familyNotification = new SendNewRegistrationNotification(Campista::class, $family->id, $family->nome);
    $teamNotification = new SendNewRegistrationNotification(EquipeTrabalho::class, $team->id, $team->nome);
    $familyNotification->handle();
    $removedId = $user->notifications()->sole()->id;

    $teamNotification->handle();
    $retainedId = $user->notifications()->whereKeyNot($removedId)->sole()->id;

    DeleteFamilyRegistration::execute($family);
    $familyNotification->handle();

    expect($user->notifications()->sole()->id)->toBe($retainedId);
});
