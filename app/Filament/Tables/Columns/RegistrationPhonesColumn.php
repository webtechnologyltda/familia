<?php

namespace App\Filament\Tables\Columns;

use App\Support\Contact\WhatsApp;
use Filament\Tables\Columns\TextColumn;

final class RegistrationPhonesColumn extends TextColumn
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Telefones')
            ->state(fn ($record): array => WhatsApp::registrationPhones((array) $record->form_data))
            ->url(fn ($state): ?string => WhatsApp::url($state), shouldOpenInNewTab: true)
            ->listWithLineBreaks();
    }
}
