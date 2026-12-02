<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Enums\TipoLacamento;
use App\Filament\Resources\LancamentoResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditLancamento extends EditRecord
{
    protected static string $resource = LancamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->visible(fn () => ! $this->record->registration_id && ! $this->record->estorno_de && ! $this->record->cobranca_de),
        ];
    }

    public function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['tipo'] == TipoLacamento::Despesa->value && $data['valor'] > 0) || $data['tipo'] != TipoLacamento::Despesa->value && $data['valor'] < 0) {
            $data['valor'] *= -1;
        }
        if ($this->record->registration_id || $this->record->estorno_de || $this->record->cobranca_de) {
            if ((int) $data['status'] !== $this->record->status->value || (int) $data['forma_pagamento'] !== $this->record->forma_pagamento->value) {
                throw ValidationException::withMessages(['data.status' => 'Use o recebimento ou o cancelamento da inscrição para movimentar uma cobrança vinculada.']);
            }
        }
        if (($this->record->registration_id || $this->record->estorno_de || $this->record->cobranca_de) && (
            (int) $data['valor'] !== $this->record->valor || (int) $data['tipo'] !== $this->record->tipo->value
        )) {
            throw ValidationException::withMessages(['data.valor' => 'Edite os integrantes na inscrição para ajustar o valor da cobrança.']);
        }

        return parent::mutateFormDataBeforeSave($data);
    }
}
