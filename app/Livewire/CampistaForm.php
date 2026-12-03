<?php

namespace App\Livewire;

use App\Enums\StatusInscricao;
use App\Filament\Forms\FamilyRegistrationForm;
use App\Models\Campista;
use App\Settings\GeneralSettings;
use App\Support\FamilyRegistration;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Concerns\RestrictsFileUploadsToSchemaComponents;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Session;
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
    public array $settings = [];

    #[Session]
    public bool $comprado = false;

    #[Session]
    public bool $espera = false;

    public function mount(): void
    {
        $this->settings = Arr::only(app(GeneralSettings::class)->toArray(), ['liberacao_inscricoes_status', 'liberacao_inscricoes_equipe_trabalho_status', 'liberacao_inscricoes_bloco', 'valor_equipe_interna']);
        $this->submissionKey = (string) Str::uuid();
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components(FamilyRegistrationForm::publicSteps('Inscrever família'));
    }

    public function submitForm(): void
    {
        if ($this->comprado) {
            return;
        }
        $family = FamilyRegistration::save(new Campista, $this->form->getState(), public: true, submissionKey: $this->submissionKey);
        $this->espera = $family->status === StatusInscricao::Espera;
        $this->comprado = true;
        $this->dispatch('inscricao-realizada');
    }

    public function compraNovaPassagem(): void
    {
        $this->comprado = false;
        $this->espera = false;
        $this->submissionKey = (string) Str::uuid();
        $this->form->fill();
    }

    public function render()
    {
        return view('livewire.campista-form');
    }
}
