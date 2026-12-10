<?php

use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('serves authorized previews as inline images and PDFs while retaining downloads', function () {
    $disk = Storage::fake(config('filament.default_filesystem_disk'));
    $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIW2NgYGD4DwABBAEAw7Hf7wAAAABJRU5ErkJggg==');
    $pdf = file_get_contents(public_path('pdf/termo.pdf'));
    $disk->put('financeiro/comprovantes/pagamento.png', $image);
    $disk->put('financeiro/comprovantes/comprovante.pdf', $pdf);
    $entry = Lancamento::create([
        'nome' => 'Pagamento com comprovantes',
        'data' => today(),
        'tipo' => TipoLacamento::Despesa,
        'status' => StatusLacamento::Pago,
        'valor' => -500,
        'comprovante' => [
            'financeiro/comprovantes/pagamento.png',
            'financeiro/comprovantes/comprovante.pdf',
        ],
    ]);

    $user = User::factory()->create();
    $preview = route('financeiro.comprovante.preview', [$entry, 0]);
    $this->actingAs($user)->get($preview)->assertForbidden();
    $user->assignRole('Super Administrador');
    $this->get($preview)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('Content-Disposition', 'inline')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertStreamedContent($image);
    $this->get(route('financeiro.comprovante.preview', [$entry, 1]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline')
        ->assertStreamedContent($pdf);
    $this->get(route('financeiro.comprovante', [$entry, 1]))->assertDownload('comprovante.pdf');
    $this->get(route('financeiro.comprovante.preview', [$entry, 2]))->assertNotFound();
});

it('rejects unsafe inline file contents even with a permitted extension', function (string $contents) {
    $disk = Storage::fake(config('filament.default_filesystem_disk'));
    $path = 'financeiro/comprovantes/comprovante.png';
    $disk->put($path, $contents);
    $entry = Lancamento::create([
        'nome' => 'Pagamento com comprovante legado',
        'data' => today(),
        'tipo' => TipoLacamento::Despesa,
        'status' => StatusLacamento::Pago,
        'valor' => -500,
        'comprovante' => [$path],
    ]);
    $admin = User::factory()->create();
    $admin->assignRole('Super Administrador');

    $this->actingAs($admin)->get(route('financeiro.comprovante.preview', [$entry, 0]))->assertUnsupportedMediaType();
    $this->get(route('financeiro.comprovante', [$entry, 0]))->assertDownload('comprovante.png');
})->with([
    'HTML' => '<!doctype html><title>Comprovante</title>',
    'SVG' => '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><rect width="100" height="100"/></svg>',
]);
