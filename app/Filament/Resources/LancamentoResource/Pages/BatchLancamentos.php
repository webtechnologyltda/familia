<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Filament\Resources\LancamentoResource;
use App\Filament\Resources\LancamentoResource\Forms\LancamentoForm;
use App\Models\Lancamento;
use App\Support\Financeiro\LedgerItems;
use Filament\Forms\Components\Repeater;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BatchLancamentos extends Page
{
    use Concerns\HasLancamentoHelpAction;

    protected function getHeaderActions(): array
    {
        return [$this->lancamentoHelpAction()];
    }

    protected static string $resource = LancamentoResource::class;

    protected static ?string $title = 'Lançamentos em lote';

    protected string $view = 'filament.resources.lancamento-resource.pages.batch-lancamentos';

    public array $data = [];

    public function mount(): void
    {
        abort_unless(LancamentoResource::canCreate(), 403);
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->model(Lancamento::class)->statePath('data')->components([
            Repeater::make('lancamentos')->label('Lançamentos')->minItems(1)->required()->columnSpanFull()
                ->cloneable()->cloneAction(fn ($action) => $action->label('Duplicar lançamento'))
                ->itemLabel(fn (array $state) => $state['nome'] ?? 'Novo lançamento')
                ->addActionLabel('Adicionar lançamento')->schema(LancamentoForm::getFormSchema()),
        ]);
    }

    public function createBatch(): void
    {
        abort_unless(LancamentoResource::canCreate(), 403);
        $rows = $this->form->getState()['lancamentos'];
        DB::transaction(function () use ($rows) {
            $batch = (string) Str::uuid();
            foreach ($rows as $values) {
                $entry = new Lancamento;
                $entry->lote_pagamento = $batch;
                LedgerItems::save($entry, $values, auth()->id());
            }
        });
        Notification::make()->success()->title('Lote registrado')->send();
        $this->redirect(LancamentoResource::getUrl());
    }
}
