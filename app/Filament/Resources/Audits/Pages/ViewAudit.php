<?php

namespace App\Filament\Resources\Audits\Pages;

use App\Filament\Resources\Audits\AuditResource;
use Filament\Resources\Pages\ViewRecord;

class ViewAudit extends ViewRecord
{
    protected static string $resource = AuditResource::class;

    protected static ?string $title = 'Detalhes da auditoria';

    #[\Override]
    public function getSubheading(): ?string
    {
        return 'Rastreamento completo e somente leitura do evento selecionado.';
    }

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [];
    }
}
