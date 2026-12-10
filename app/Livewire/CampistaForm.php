<?php

namespace App\Livewire;

use App\Enums\LiberacaoInscricoesStatusEnum;
use App\Enums\StatusInscricao;
use App\Filament\Forms\FamilyRegistrationForm;
use App\Models\Campista;
use App\Settings\GeneralSettings;
use App\Support\FamilyRegistration;
use App\Support\RegistrationConfirmation;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Concerns\RestrictsFileUploadsToSchemaComponents;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CampistaForm extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use RestrictsFileUploadsToSchemaComponents;

    public array $data = [];

    #[Locked]
    public string $submissionKey;

    #[Locked]
    public bool $comprado = false;

    public function mount(): void
    {
        $this->submissionKey = (string) Str::uuid();
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components(FamilyRegistrationForm::publicSteps('Inscrever família', collectSex: true));
    }

    public function submitForm(): void
    {
        if ($this->comprado || app(GeneralSettings::class)->campistaRegistrationStatus() !== LiberacaoInscricoesStatusEnum::LIBERADO) {
            return;
        }
        $family = FamilyRegistration::save(new Campista, $this->form->getState(), public: true, submissionKey: $this->submissionKey);
        $this->comprado = true;
        RegistrationConfirmation::remember('familia', $family->status === StatusInscricao::Espera);
        $this->redirectRoute('inscricao.confirmacao', ['tipo' => 'familia']);
    }

    public function render()
    {
        return view('livewire.campista-form', [
            'registrationStatus' => app(GeneralSettings::class)->campistaRegistrationStatus(),
        ]);
    }
}
