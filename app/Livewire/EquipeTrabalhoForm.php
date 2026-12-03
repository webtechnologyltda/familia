<?php

namespace App\Livewire;

use App\Enums\StatusInscricao;
use App\Filament\Forms\FamilyRegistrationForm;
use App\Models\EquipeTrabalho;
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

class EquipeTrabalhoForm extends Component implements HasActions, HasSchemas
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
    public bool $inscrito = false;

    #[Session]
    public bool $espera = false;

    public function boot(GeneralSettings $settings): void
    {
        abort_unless($settings->equipe_trabalho_habilitada, 404);
    }

    public function mount(): void
    {
        $this->settings = Arr::only(app(GeneralSettings::class)->toArray(), ['liberacao_inscricoes_status', 'liberacao_inscricoes_equipe_trabalho_status', 'liberacao_inscricoes_bloco', 'valor_equipe_interna']);
        $this->submissionKey = (string) Str::uuid();
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components(FamilyRegistrationForm::publicSteps('Inscrever-se para trabalhar'));
    }

    public function submitForm(): void
    {
        if ($this->inscrito) {
            return;
        }
        $family = FamilyRegistration::save(new EquipeTrabalho, $this->form->getState(), public: true, submissionKey: $this->submissionKey);
        $this->espera = $family->status === StatusInscricao::Espera;
        $this->inscrito = true;
        $this->dispatch('inscricao-realizada');
    }

    public function realizarNovaInscricao(): void
    {
        $this->inscrito = false;
        $this->espera = false;
        $this->submissionKey = (string) Str::uuid();
        $this->form->fill();
    }

    public function render()
    {
        return view('livewire.equipe-trabalho-form');
    }
}
