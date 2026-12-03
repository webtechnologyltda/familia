<?php

namespace App\Filament\Resources\Audits\Pages;

use App\Filament\Resources\Audits\AuditResource;
use Filament\Resources\Pages\ListRecords;

class ListAudits extends ListRecords
{
    protected static string $resource = AuditResource::class;

    #[\Override]
    public function getSubheading(): ?string
    {
        return 'Consulte o histórico por período, área e responsável.';
    }

    #[\Override]
    protected function getHeaderActions(): array
    {
        return [];
    }
}
