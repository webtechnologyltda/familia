<?php

namespace App\Filament\Actions;

use App\Support\EquipeTrabalho\TeamImportResult;
use App\Support\EquipeTrabalho\TeamResponseImport;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class ImportTeamSpreadsheet
{
    public static function make(): Action
    {
        return Action::make('importTeamSpreadsheet')
            ->label('Importar equipe')
            ->icon('heroicon-o-arrow-up-tray')
            ->color('gray')
            ->authorize(fn (): bool => auth()->user()?->isSuperAdmin() ?? false)
            ->modalWidth(Width::TwoExtraLarge)
            ->modalHeading('Importar equipe de trabalho')
            ->modalDescription('Confira a prévia antes de confirmar. Ao cadastrar novas famílias, o sistema habilita a equipe e encerra as inscrições públicas da equipe. As inscrições ficam pendentes, sem cobranças nem notificações.')
            ->modalSubmitActionLabel('Confirmar importação')
            ->modalSubmitAction(fn (Action $action, $livewire): Action => $action
                ->disabled(empty(Arr::last($livewire->mountedActions)['data']['previa']['novas'])))
            ->schema([
                FileUpload::make('planilha')
                    ->label('Planilha de respostas de 2027')
                    ->helperText('Envie o XLSX original de até 5 MB com as colunas de A a L na primeira aba.')
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'])
                    ->rule('extensions:xlsx')
                    ->validationMessages([
                        'extensions' => 'Selecione uma planilha .xlsx.',
                        'mimetypes' => 'Selecione uma planilha .xlsx válida.',
                    ])
                    ->maxSize(5120)
                    ->disk('local')
                    ->visibility('private')
                    ->storeFiles(false)
                    ->preventFilePathTampering()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (FileUpload $component, Set $set, mixed $state, TeamResponseImport $import): void {
                        $set('previa', null);
                        if (blank($state)) {
                            return;
                        }

                        $component->getContainer()->validate();
                        $result = self::process($import, $state, $component->getStatePath(), simulate: true);
                        $set('previa', [
                            'novas' => $result->new,
                            'linhas' => [$result->message(true), $result->summary, ...$result->warnings],
                        ]);
                    }),
                TextEntry::make('resumo')->label('Prévia da importação')
                    ->visible(fn (Get $get): bool => filled($get('previa')))
                    ->state(fn (Get $get): array => $get('previa.linhas') ?? [])
                    ->listWithLineBreaks(),
            ])
            ->action(function (array $data, Schema $schema, TeamResponseImport $import, Action $action): void {
                $file = $data['planilha'];
                $result = self::process($import, $file, $schema->getStatePath().'.planilha', simulate: false);
                $file->delete();

                if (! $result->new) {
                    Notification::make()->info()->title($result->message(false))->send();
                    $action->cancel();
                }

                Notification::make()->success()->title('Equipe importada')->body($result->message(false))->send();
            });
    }

    private static function process(TeamResponseImport $import, mixed $file, string $field, bool $simulate): TeamImportResult
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        if (! $file instanceof TemporaryUploadedFile) {
            throw ValidationException::withMessages([$field => 'Selecione uma nova planilha .xlsx.']);
        }

        try {
            return $import->run($file->getRealPath(), $simulate);
        } catch (InvalidArgumentException $error) {
            throw ValidationException::withMessages([$field => $error->getMessage()]);
        }
    }
}
