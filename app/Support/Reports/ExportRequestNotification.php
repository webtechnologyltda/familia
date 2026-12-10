<?php

namespace App\Support\Reports;

use App\Models\ReportExport;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

final class ExportRequestNotification
{
    public static function send(ReportExport $export): void
    {
        $notification = Notification::make();

        if ($export->isReady()) {
            $notification->success()->title('Exportação pronta')
                ->actions([
                    Action::make('download')->label('Baixar arquivo')->button()
                        ->url(route('admin.reports.exports.file', ['reportExport' => $export])),
                ]);
        } elseif ($export->isFailed()) {
            $notification->danger()->title('Não foi possível concluir a exportação')
                ->body('Consulte um superadministrador da plataforma para verificar o motivo.');
        } else {
            $notification->info()->title('Exportação em processamento')
                ->body('Você pode continuar usando o painel. O resultado aparecerá na caixa de notificações.');
        }

        $notification->send();
    }
}
