<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReportExport;
use App\Support\RegistrationExports\QueuedRegistrationExport;
use App\Support\Reports\QueuedFinancialExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportFileController extends Controller
{
    public function __invoke(Request $request, ReportExport $reportExport): StreamedResponse
    {
        $user = $request->user();

        abort_if($user === null || $reportExport->user_id !== $user->id, 403);
        if (! $reportExport->requiresDownload()) {
            abort_unless($reportExport->report_type->storedExportIsAllowed($user, $reportExport->filters), 403);
        }

        abort_if($reportExport->expires_at?->isPast(), 410);
        abort_unless($reportExport->isReady() && $reportExport->file_path !== null, 404);

        if ($reportExport->isRegistrationDocument()) {
            QueuedRegistrationExport::authorizeDownload($user, $reportExport->filters);
        } elseif ($reportExport->isFinancialDocument()) {
            QueuedFinancialExport::authorizeDownload($user, $reportExport->filters);
        }

        $disk = Storage::disk($reportExport->disk);

        abort_unless($disk->exists($reportExport->file_path), 404);

        $disposition = HeaderUtils::makeDisposition(
            $request->boolean('inline') && ! $reportExport->requiresDownload()
                ? HeaderUtils::DISPOSITION_INLINE
                : HeaderUtils::DISPOSITION_ATTACHMENT,
            $reportExport->filename,
        );

        return response()->stream(
            static function () use ($disk, $reportExport): void {
                $stream = $disk->readStream((string) $reportExport->file_path);

                if ($stream === false) {
                    return;
                }

                fpassthru($stream);
                fclose($stream);
            },
            200,
            [
                'Cache-Control' => 'private, no-store',
                'Content-Type' => $reportExport->contentType(),
                'Content-Disposition' => $disposition,
                'Content-Length' => (string) $disk->size($reportExport->file_path),
            ],
        );
    }
}
