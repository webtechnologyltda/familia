<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Enums\TipoLacamento;
use App\Filament\Resources\LancamentoResource;
use App\Models\Campista;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Support\Financeiro\LedgerItems;
use App\Support\Financeiro\RegistrationPricing;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Unexposed;

class CreateLancamento extends CreateRecord
{
    protected static string $resource = LancamentoResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    #[Locked]
    public ?int $registrationId = null;

    public function mount(): void
    {
        parent::mount();

        $registrationId = request()->query('inscricao');
        if ($registrationId === null) {
            return;
        }

        abort_unless(is_scalar($registrationId) && ctype_digit((string) $registrationId), 404);
        $family = Campista::query()->findOrFail($registrationId);
        $category = CategoriaLancamento::registrationCategoryId();
        abort_if($category === null, 409, 'A categoria de inscrição está indisponível.');
        $members = $family->form_data['familiares'] ?? [];

        $this->registrationId = $family->getKey();
        $this->form->fill(array_replace($this->data ?? [], [
            'nome' => 'Família - '.$family->nome,
            'tipo' => TipoLacamento::Receita->value,
            'items' => [[
                'nome' => 'Inscrição',
                'categoria_lancamento_id' => $category,
                'campista_id' => $family->getKey(),
                'valor' => $members === [] ? null : app(RegistrationPricing::class)->familyTotal($members),
            ]],
        ]));
    }

    #[Unexposed]
    public function canCreateAnother(): bool
    {
        return $this->registrationId === null && parent::canCreateAnother();
    }

    protected function handleRecordCreation(array $data): Model
    {
        if ($this->registrationId !== null) {
            $category = CategoriaLancamento::registrationCategoryId();
            $hasRegistration = collect($data['items'] ?? [])->contains(fn (array $item): bool => $category !== null
                && (int) ($item['categoria_lancamento_id'] ?? 0) === $category
                && (int) ($item['campista_id'] ?? 0) === $this->registrationId);

            if (! $hasRegistration || ! in_array($data['tipo'], [
                TipoLacamento::Receita, TipoLacamento::Receita->value, (string) TipoLacamento::Receita->value,
            ], true)) {
                throw ValidationException::withMessages(['data.items' => 'Mantenha um item vinculado à inscrição de origem em um lançamento de receita.']);
            }
        }

        return LedgerItems::save(new Lancamento, $data, auth()->id());
    }
}
