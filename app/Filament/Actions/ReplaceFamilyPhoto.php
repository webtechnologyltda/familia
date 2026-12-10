<?php

namespace App\Filament\Actions;

use App\Models\Campista;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

final class ReplaceFamilyPhoto
{
    public static function make(): Action
    {
        return Action::make('replaceFamilyPhoto')
            ->label(fn (Campista $record): string => $record->avatar_url ? 'Substituir foto da família' : 'Adicionar foto da família')
            ->icon('heroicon-o-camera')
            ->authorize('update')
            ->databaseTransaction(false)
            ->modalWidth(Width::Medium)
            ->modalSubmitActionLabel('Salvar foto')
            ->schema([
                FileUpload::make('avatar_url')
                    ->label('Nova foto da família')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->rule('extensions:jpg,jpeg,png,webp')
                    ->maxSize(4096)
                    ->helperText('Use JPG, JPEG, PNG ou WebP de até 4 MB.')
                    ->validationMessages([
                        'mimetypes' => 'Envie uma foto em JPG, JPEG, PNG ou WebP.',
                        'extensions' => 'Envie uma foto em JPG, JPEG, PNG ou WebP.',
                    ])
                    ->disk('public')
                    ->storeFiles(false)
                    ->preventFilePathTampering()
                    ->required(),
            ])
            ->action(self::replace(...))
            ->successNotificationTitle('Foto da família atualizada');
    }

    private static function replace(Campista $record, array $data, Schema $schema): void
    {
        Gate::authorize('update', $record);

        $photo = $data['avatar_url'];
        $field = $schema->getStatePath().'.avatar_url';
        if (! $photo instanceof TemporaryUploadedFile || ! is_resource($stream = $photo->readStream())) {
            throw ValidationException::withMessages([$field => 'Selecione uma nova foto da família.']);
        }

        $disk = Storage::disk('public');
        $path = 'foto-formulario/'.$photo->hashName();

        try {
            try {
                if (! $disk->put($path, $stream, 'public')) {
                    throw ValidationException::withMessages([$field => 'Não foi possível salvar a foto. Tente novamente.']);
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            $record->getConnection()->transaction(function () use ($record, $path): void {
                $family = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
                Gate::authorize('update', $family);
                $family->update(['avatar_url' => $path]);
            });
        } catch (Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }

        $record->refresh();
    }
}
