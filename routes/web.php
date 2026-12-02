<?php

use App\Http\Controllers\Admin\ReportExportFileController;
use App\Http\Controllers\FamilyInvitationController;
use App\Support\RegistrationAccessGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$campistaRegistrationPage = function (Request $request, RegistrationAccessGuard $accessGuard) {
    $settings = $accessGuard->ensureCodes();

    if (! $accessGuard->canAccess($request, RegistrationAccessGuard::AUDIENCE_CAMPISTAS, $settings)) {
        return $accessGuard->forbiddenResponse();
    }

    return view('welcome', compact('settings'));
};

$workTeamRegistrationPage = function (Request $request, RegistrationAccessGuard $accessGuard) {
    $settings = $accessGuard->ensureCodes();

    if (! $accessGuard->canAccess($request, RegistrationAccessGuard::AUDIENCE_EQUIPE_TRABALHO, $settings)) {
        return $accessGuard->forbiddenResponse();
    }

    return view('incricao-equipe-trabalho-page', compact('settings'));
};

Route::get('/inscricao-familia/acesso/{codigo}', function (Request $request, string $codigo, RegistrationAccessGuard $accessGuard) {
    if (! $accessGuard->authorizeUsingCode($request, RegistrationAccessGuard::AUDIENCE_CAMPISTAS, $codigo)) {
        return $accessGuard->forbiddenResponse();
    }

    return redirect()->route($accessGuard->targetRouteName(RegistrationAccessGuard::AUDIENCE_CAMPISTAS));
})->name('campista.access');

Route::get('/inscricao-equipe-trabalho/acesso/{codigo}', function (Request $request, string $codigo, RegistrationAccessGuard $accessGuard) {
    if (! $accessGuard->authorizeUsingCode($request, RegistrationAccessGuard::AUDIENCE_EQUIPE_TRABALHO, $codigo)) {
        return $accessGuard->forbiddenResponse();
    }

    return redirect()->route($accessGuard->targetRouteName(RegistrationAccessGuard::AUDIENCE_EQUIPE_TRABALHO));
})->name('inscricao-equipe-trabalho.access');

Route::get('/', fn (Request $request, RegistrationAccessGuard $accessGuard) => $accessGuard->rootRedirectRouteName() === 'campista' ? $campistaRegistrationPage($request, $accessGuard) : redirect()->route('inscricao-equipe-trabalho'))->name('welcome');

Route::get('/inscricao-familia', $campistaRegistrationPage)->name('campista');

Route::get('/politica-privacidade', function () {
    return view('politica-privacidade');
})->name('politica-privacidade');

Route::get('/termos-inscricao', function () {
    return view('termos-inscricao');
})->name('termos-inscricao');

Route::get('/pdf/{filename}', function ($filename) {
    return response()->file(public_path('pdf/'.$filename));
})->whereIn('filename', ['termo.pdf', 'termo_equipe.pdf'])->name('pdf.show');

Route::get('/inscricao-equipe-trabalho', $workTeamRegistrationPage)->name('inscricao-equipe-trabalho');

Route::get('/admin/relatorios/arquivos/{reportExport}', ReportExportFileController::class)
    ->middleware('auth')->name('admin.reports.exports.file');

Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('/convite/{family}/{key}', [FamilyInvitationController::class, 'show'])->name('family.invitation');
    Route::post('/convite/{family}/{key}', [FamilyInvitationController::class, 'confirm']);
});
