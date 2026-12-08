<?php

use App\Actions\Reports\ExportFamilyReportHtmlAction;
use App\Http\Controllers\Admin\ReportExportFileController;
use App\Http\Controllers\FamilyInvitationController;
use App\Settings\GeneralSettings;
use App\Support\CampPublicUrls;
use App\Support\RegistrationAccessGuard;
use App\Support\RegistrationConfirmation;
use App\Support\Reports\FamilyReportType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$campistaRegistrationPage = function (Request $request, RegistrationAccessGuard $accessGuard) {
    $settings = $accessGuard->ensureCodes();

    if (! $accessGuard->canAccess($request, RegistrationAccessGuard::AUDIENCE_CAMPISTAS, $settings)) {
        return $accessGuard->forbiddenResponse();
    }

    $waiting = RegistrationConfirmation::waiting('familia');

    return response()->view('welcome', compact('settings', 'waiting'))->header('Cache-Control', 'private, no-store');
};

$workTeamRegistrationPage = function (Request $request, RegistrationAccessGuard $accessGuard) {
    $settings = $accessGuard->ensureCodes();

    abort_unless($settings->equipe_trabalho_habilitada, 404);

    if (! $accessGuard->canAccess($request, RegistrationAccessGuard::AUDIENCE_EQUIPE_TRABALHO, $settings)) {
        return $accessGuard->forbiddenResponse();
    }

    $waiting = RegistrationConfirmation::waiting('equipe');

    return response()->view('incricao-equipe-trabalho-page', compact('settings', 'waiting'))->header('Cache-Control', 'private, no-store');
};

Route::get('/inscricao-familia/acesso/{codigo}', function (Request $request, string $codigo, RegistrationAccessGuard $accessGuard) {
    if (! $accessGuard->authorizeUsingCode($request, RegistrationAccessGuard::AUDIENCE_CAMPISTAS, $codigo)) {
        return $accessGuard->forbiddenResponse();
    }

    return redirect()->route($accessGuard->targetRouteName(RegistrationAccessGuard::AUDIENCE_CAMPISTAS));
})->name('campista.access');

Route::get('/inscricao-equipe-trabalho/acesso/{codigo}', function (Request $request, string $codigo, RegistrationAccessGuard $accessGuard) {
    abort_unless(app(GeneralSettings::class)->equipe_trabalho_habilitada, 404);

    if (! $accessGuard->authorizeUsingCode($request, RegistrationAccessGuard::AUDIENCE_EQUIPE_TRABALHO, $codigo)) {
        return $accessGuard->forbiddenResponse();
    }

    return redirect()->route($accessGuard->targetRouteName(RegistrationAccessGuard::AUDIENCE_EQUIPE_TRABALHO));
})->name('inscricao-equipe-trabalho.access');

Route::get('/', fn (Request $request, RegistrationAccessGuard $accessGuard) => $accessGuard->rootRedirectRouteName() === 'campista' ? $campistaRegistrationPage($request, $accessGuard) : redirect()->route('inscricao-equipe-trabalho'))->name('welcome');

Route::get('/inscricao-familia', $campistaRegistrationPage)->name('campista');

Route::get('/inscricao/{tipo}/confirmacao', function (string $tipo, GeneralSettings $settings) {
    $workTeam = $tipo === 'equipe';
    $waiting = RegistrationConfirmation::waiting($tipo);
    if ($waiting === null) {
        return redirect()->route($workTeam ? 'inscricao-equipe-trabalho' : 'campista');
    }

    return response()->view('inscricao-confirmacao', [
        'workTeam' => $workTeam,
        'waiting' => $waiting,
        'settings' => $settings,
    ])->header('Cache-Control', 'private, no-store');
})->whereIn('tipo', ['familia', 'equipe'])->name('inscricao.confirmacao');

Route::post('/inscricao/{tipo}/nova', function (string $tipo) {
    RegistrationConfirmation::forget($tipo);

    return redirect()->to(route($tipo === 'equipe' ? 'inscricao-equipe-trabalho' : 'campista').'#formulario');
})->whereIn('tipo', ['familia', 'equipe'])->name('inscricao.nova');

Route::get('/robots.txt', function () {
    $directives = app()->isProduction()
        ? "User-agent: *\nDisallow: /admin\nSitemap: ".CampPublicUrls::forRoute('sitemap')."\n"
        : "User-agent: *\nDisallow: /\n";

    return response($directives)->header('Content-Type', 'text/plain; charset=UTF-8');
});

Route::get('/sitemap.xml', function (RegistrationAccessGuard $guard, GeneralSettings $settings) {
    abort_unless(app()->isProduction(), 404);

    $urls = array_filter([
        CampPublicUrls::registration($guard, $settings),
        CampPublicUrls::forRoute('politica-privacidade'),
        CampPublicUrls::forRoute('termos-inscricao'),
    ]);

    return response()->view('sitemap', compact('urls'))->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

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

Route::get('/admin/relatorios/previa/{type}', function (Request $request, FamilyReportType $type, ExportFamilyReportHtmlAction $report) {
    abort_unless($request->user()->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')), 403);

    return response($report->output($type, $request->only(['tribo_id', 'presenca']), $request->user()))
        ->header('Cache-Control', 'private, no-store');
})->middleware('auth')->name('admin.reports.preview');

Route::get('/admin/relatorios/arquivos/{reportExport}', ReportExportFileController::class)
    ->middleware('auth')->name('admin.reports.exports.file');

Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('/convite/{family}/{key}', [FamilyInvitationController::class, 'show'])->name('family.invitation');
    Route::post('/convite/{family}/{key}', [FamilyInvitationController::class, 'confirm']);
});

Route::get('/admin/financeiro/comprovantes/{lancamento}/{indice}', function (\App\Models\Lancamento $lancamento, int $indice) {
    abort_unless(auth()->user()->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')), 403);
    \Illuminate\Support\Facades\Gate::authorize('view', $lancamento);
    $file = ((array) $lancamento->comprovante)[$indice] ?? null;
    abort_unless(is_string($file) && filled($file), 404);
    $disk = \Illuminate\Support\Facades\Storage::disk(config('filament.default_filesystem_disk'));
    abort_unless($disk->exists($file), 404);

    return $disk->download($file, null, ['Content-Type' => 'application/octet-stream']);
})->whereNumber('indice')->middleware('auth')->name('financeiro.comprovante');
