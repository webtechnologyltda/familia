<?php

namespace App\Filament\Forms\Components;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Vite;
use Illuminate\Validation\ValidationException;
use JeffersonGoncalves\Cep\Models\Cep;
use Livewire\Component;

final class RegistrationCepInput extends TextInput
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->mask('99999-999')
            ->minLength(9)
            ->regex('/^\d{5}-\d{3}$/D')
            ->inputMode('numeric')
            ->autocomplete('postal-code')
            ->extraAttributes(fn (): array => [
                'class' => 'camp-cep-input',
                'x-load' => '',
                'x-load-src' => Vite::asset('resources/js/registration-cep-input.js'),
                'x-data' => 'registrationCepInput',
                'data-cep-state-path' => $this->getStatePath(),
            ])
            ->extraInputAttributes([
                'x-on:input.debounce.150ms' => 'lookupCep()',
                'x-on:keydown.enter.prevent' => 'lookupCep(true)',
                'x-bind:readonly' => 'cepLookupPending',
            ])
            ->suffixAction(fn (): Action => Action::make('lookupCep')
                ->label('Buscar CEP')
                ->icon('heroicon-o-magnifying-glass')
                ->iconButton()
                ->alpineClickHandler('lookupCep(true)')
                ->livewireTarget($this->getStatePath())
                ->extraAttributes([
                    'x-bind:class' => "{ 'fi-loading': cepLookupPending }",
                    'x-bind:disabled' => 'cepLookupPending',
                    'x-bind:aria-busy' => 'cepLookupPending',
                    'x-bind:aria-label' => "cepLookupPending ? 'Buscando CEP' : 'Buscar CEP'",
                ]), isInline: true)
            ->afterStateUpdated(function (mixed $state, Component $livewire, Set $set): void {
                if (! is_string($state) || ! preg_match('/^\d{5}-\d{3}$/D', $state)) {
                    return;
                }

                $livewire->resetValidation($this->getStatePath());
                $address = Cep::findByCep($state);

                if (blank($address['cep'])) {
                    throw ValidationException::withMessages([
                        $this->getStatePath() => 'Endereço não encontrado. Confira o CEP ou preencha o endereço manualmente.',
                    ]);
                }

                $set('form_data.rua', $address['street']);
                $set('form_data.bairro', $address['neighborhood']);
                $set('form_data.cidade', $address['city']);
                $set('form_data.estado', $address['state']);
            });
    }
}
