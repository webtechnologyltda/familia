<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lancamento;
use Filament\Facades\Filament;
use finfo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LedgerProofController extends Controller
{
    private const array PREVIEW_MIME_TYPES = [
        'application/pdf',
        'image/avif',
        'image/bmp',
        'image/gif',
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function download(Request $request, Lancamento $lancamento, int $indice): StreamedResponse
    {
        [$disk, $file] = $this->resolveProof($request, $lancamento, $indice);

        return $disk->download($file, null, ['Content-Type' => 'application/octet-stream']);
    }

    public function preview(Request $request, Lancamento $lancamento, int $indice): StreamedResponse
    {
        [$disk, $file] = $this->resolveProof($request, $lancamento, $indice);
        $length = $disk->size($file);
        $stream = $disk->readStream($file);
        abort_unless(is_resource($stream), 404);

        $prefix = fread($stream, 8192);
        $mimeType = is_string($prefix) ? (new finfo(FILEINFO_MIME_TYPE))->buffer($prefix) : false;
        if (! in_array($mimeType, self::PREVIEW_MIME_TYPES, true)) {
            fclose($stream);
            abort(415);
        }

        return response()->stream(function () use ($prefix, $stream): void {
            try {
                echo $prefix;
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, headers: [
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline',
            'Content-Length' => $length,
            'Content-Security-Policy' => "frame-ancestors 'self'",
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    /** @return array{FilesystemAdapter, string} */
    private function resolveProof(Request $request, Lancamento $lancamento, int $indice): array
    {
        abort_unless($request->user()->canAccessPanel(Filament::getPanel('admin')), 403);
        Gate::authorize('view', $lancamento);

        $file = ((array) $lancamento->comprovante)[$indice] ?? null;
        abort_unless(is_string($file) && filled($file), 404);

        $disk = Storage::disk(config('filament.default_filesystem_disk'));
        abort_unless($disk->exists($file), 404);

        return [$disk, $file];
    }
}
