<?php

use App\Enums\LiberacaoInscricoesEquipeTrabalhoStatusEnum;
use App\Enums\StatusInscricaoEquipeTrabalho;
use App\Filament\Pages\GeneralSettingsPage;
use App\Filament\Resources\EquipeTrabalhoResource\Pages\EditEquipeTrabalho;
use App\Filament\Resources\EquipeTrabalhoResource\Pages\ListEquipeTrabalhos;
use App\Filament\Resources\EquipeTrabalhoResource\Pages\ViewEquipeTrabalho;
use App\Jobs\SendNewRegistrationNotification;
use App\Models\EquipeTrabalho;
use App\Models\Lancamento;
use App\Models\User;
use App\Settings\GeneralSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

function teamWorkbook(array $rows): string
{
    $file = storage_path('framework/testing/'.Str::uuid().'.xlsx');
    File::ensureDirectoryExists(dirname($file));
    $writer = new Writer;
    $writer->openToFile($file);
    $writer->addRow(Row::fromValues([
        'Carimbo de data/hora', 'A sua família pode participar das formações',
        'A sua família pode participar da vivência', 'Nome, sobrenome e data de nascimento',
        'Telefone representante', 'Qual edição', 'Em quais Acampamentos',
        'Quais funções', 'Quais as 03 funções', 'Adicione uma foto',
        'Qual momento ou desafio', 'Endereço de e-mail',
    ]));
    foreach ($rows as $i => [$names, $phone]) {
        $writer->addRow(Row::fromValuesWithStyles([
            new DateTimeImmutable("2026-12-01 12:00:0{$i}"), 'Sim', 'Não', $names, $phone,
            '1° Acampamento Família, 2° Acampamento Família', 'Primeira Vez', "Apoio\nCozinha",
            'Externa, Secretaria, Manutenção', 'https://drive.google.com/open?id=example',
            "Aprender, servir\ne agradecer.", "familia{$i}@example.org",
        ], columnStyles: [(new Style)->setFormat('yyyy-mm-dd hh:mm:ss')]));
    }
    $writer->close();

    return $file;
}

afterEach(function () {
    if (isset($this->workbook)) {
        File::delete($this->workbook);
    }
});

it('simulates and imports pending families once without billing or notifications', function () {
    Queue::fake();
    $settings = app(GeneralSettings::class);
    $settings->equipe_trabalho_habilitada = false;
    $settings->save();
    $file = $this->workbook = teamWorkbook([
        ['Ana Silva 03/02/85Bruno Silva (21.12.2014) e Clara Silva 26 0570', 47999991234],
        ["Davi Lima e Eva Lima\n23/06/2008 e 05/08/1968", '(47) 99999-1111 mãe, 47 99999-2222 pai, 47 99999-3333'],
        ['Família Costa', 'Sem número'],
        ['Ana Costa 43, Bia Costa 5 anos.', '99999-9999'],
    ]);
    $this->artisan('equipe:importar', ['arquivo' => $file, '--simular' => true])->assertSuccessful();
    expect(EquipeTrabalho::count())->toBe(0)
        ->and(app(GeneralSettings::class)->equipe_trabalho_habilitada)->toBeFalse();
    $this->artisan('equipe:importar', ['arquivo' => $file])->assertSuccessful();
    $settings = app(GeneralSettings::class);
    expect($settings->equipe_trabalho_habilitada)->toBeTrue()
        ->and($settings->liberacao_inscricoes_equipe_trabalho_status)->toBe(LiberacaoInscricoesEquipeTrabalhoStatusEnum::ENCERRADO->value);
    $this->get(route('inscricao-equipe-trabalho'))->assertSeeText('Inscrições para a equipe de trabalho encerradas!');
    [$a, $b, $c, $d] = EquipeTrabalho::orderBy('id')->get();
    expect($a->nome)->toBe('Silva')
        ->and($a->status)->toBe(StatusInscricaoEquipeTrabalho::Pendente)
        ->and($a->form_data['telefone_contato'])->toBe('47999991234')
        ->and(array_column($a->form_data['familiares'], 'nome'))->toBe(['Ana Silva', 'Bruno Silva', 'Clara Silva'])
        ->and(array_column($a->form_data['familiares'], 'data_nascimento'))->toBe(['1985-02-03', '2014-12-21', '1970-05-26'])
        ->and($a->form_data['funcoes_anteriores'])->toBe(['Apoio', 'Cozinha'])
        ->and($a->form_data['momento_marcante'])->toBe("Aprender, servir\ne agradecer.")
        ->and($b->form_data['familiares'][1])->toMatchArray(['nome' => 'Eva Lima', 'data_nascimento' => '1968-08-05'])
        ->and($b->form_data['telefone_contato2'])->toBe('47999993333')
        ->and($c->form_data['familiares'])->toBe([])
        ->and($c->form_data['telefone_contato'])->toBeNull()
        ->and($d->form_data['familiares'][1])->toMatchArray(['idade_informada' => 5, 'data_nascimento' => null]);

    $this->actingAs(User::factory()->create()->assignRole('Super Administrador'));
    Livewire::test(ViewEquipeTrabalho::class, ['record' => $b->id])
        ->assertSee('https://wa.me/5547999993333', false)
        ->assertSee('https://drive.google.com/open?id=example', false);
    Livewire::test(EditEquipeTrabalho::class, ['record' => $a->id])
        ->fillForm(['nome' => 'Corrigido', 'form_data.telefone_contato' => '(47) 99999-1234'])
        ->call('save')->assertHasNoFormErrors();
    Livewire::test(EditEquipeTrabalho::class, ['record' => $c->id])
        ->fillForm(['descricao' => 'Confirmar nomes'])->call('save')->assertHasNoFormErrors();
    $this->artisan('equipe:importar', ['arquivo' => $file])->expectsOutputToContain('A carga já foi feita')->assertSuccessful();
    expect(EquipeTrabalho::count())->toBe(4)
        ->and($a->fresh()->nome)->toBe('Corrigido')
        ->and($a->fresh()->form_data['telefone_contato'])->toBe('47999991234')
        ->and($c->fresh()->descricao)->toBe('Confirmar nomes')
        ->and(Lancamento::count())->toBe(0);
    Queue::assertNotPushed(SendNewRegistrationNotification::class);
});

it('rejects the entire sheet on invalid dates or conflicting existing contacts', function (string $name) {
    EquipeTrabalho::create(['nome' => 'Existente', 'form_data' => ['telefone_contato' => '(47) 99999-2233']]);
    $file = $this->workbook = teamWorkbook([['Ana Silva 01/12/1993', '47999991122'], [$name, '47999992233']]);
    $this->artisan('equipe:importar', ['arquivo' => $file])->assertFailed();
    expect(EquipeTrabalho::sole()->nome)->toBe('Existente');
})->with(['Bia Silva 31/02/2010', 'Bia Silva 28/02/2010']);

it('previews a private spreadsheet and imports it once from the team list', function () {
    Queue::fake([SendNewRegistrationNotification::class]);
    $this->workbook = teamWorkbook([['Ana Lima 01/12/1993', '47999991122'], ['Família Costa', '']]);
    $upload = fn () => UploadedFile::fake()->createWithContent('respostas.xlsx', file_get_contents($this->workbook));
    $page = Livewire::actingAs(User::factory()->create()->assignRole('Super Administrador'))
        ->test(ListEquipeTrabalhos::class)
        ->mountAction('importTeamSpreadsheet')
        ->set('mountedActions.0.data.planilha', [$upload()])
        ->assertHasNoErrors()
        ->assertMountedActionModalSee('Novas inscrições a importar: 2')
        ->assertMountedActionModalSee('Sem nomes individuais (linhas 3)')
        ->assertMountedActionModalDontSee('familia0@example.org');
    expect(EquipeTrabalho::count())->toBe(0);

    $page->callMountedAction()->assertHasNoErrors()->assertNotified('Equipe importada')
        ->assertSee('Lima')
        ->mountAction('importTeamSpreadsheet')
        ->set('mountedActions.0.data.planilha', [$upload()])
        ->assertMountedActionModalSee('A carga já foi feita')
        ->callMountedAction()->assertHasNoErrors();
    expect(EquipeTrabalho::count())->toBe(2)
        ->and(EquipeTrabalho::first()->status)->toBe(StatusInscricaoEquipeTrabalho::Pendente)
        ->and(Lancamento::count())->toBe(0);
    Queue::assertNotPushed(SendNewRegistrationNotification::class);
});

it('allows the super admin to import from settings when team management is disabled', function () {
    $settings = app(GeneralSettings::class);
    $settings->equipe_trabalho_habilitada = false;
    $settings->save();
    $this->workbook = teamWorkbook([['Ana Lima 01/12/1993', '47999991122']]);
    $upload = UploadedFile::fake()->createWithContent('respostas.xlsx', file_get_contents($this->workbook));

    Livewire::actingAs(User::factory()->create()->assignRole('Super Administrador'))
        ->test(GeneralSettingsPage::class)
        ->mountAction('importTeamSpreadsheet')
        ->set('mountedActions.0.data.planilha', [$upload])
        ->assertSet('data.equipe_trabalho_habilitada', false)
        ->callMountedAction()->assertHasNoErrors()
        ->assertSet('data.equipe_trabalho_habilitada', true)
        ->assertSet('data.liberacao_inscricoes_equipe_trabalho_status', LiberacaoInscricoesEquipeTrabalhoStatusEnum::ENCERRADO->value)
        ->assertActionHidden('importTeamSpreadsheet');
    expect(EquipeTrabalho::sole()->nome)->toBe('Lima');
});

it('blocks team imports for other roles even with direct permissions', function (string $role) {
    $user = User::factory()->create()->assignRole($role);
    $user->givePermissionTo(['view_any_equipe::trabalho', 'create_equipe::trabalho', 'page_GeneralSettingsPage']);

    Livewire::actingAs($user)->test(ListEquipeTrabalhos::class)
        ->assertActionHidden('importTeamSpreadsheet')
        ->call('mountAction', 'importTeamSpreadsheet')->assertActionNotMounted('importTeamSpreadsheet');

    $settings = app(GeneralSettings::class);
    $settings->equipe_trabalho_habilitada = false;
    $settings->save();
    Livewire::test(GeneralSettingsPage::class)
        ->assertActionHidden('importTeamSpreadsheet')
        ->call('mountAction', 'importTeamSpreadsheet')->assertActionNotMounted('importTeamSpreadsheet');

    expect(EquipeTrabalho::count())->toBe(0);
})->with(['Administrador', 'Financeiro', 'Enfermaria', 'Usuário Comum']);

it('rejects invalid uploads in the preview and on direct submission', function (string $type) {
    $file = match ($type) {
        'format' => UploadedFile::fake()->createWithContent('arquivo.xlsx', 'não é uma planilha'),
        'extension' => UploadedFile::fake()->create('arquivo.zip', 10, 'application/zip'),
        'size' => UploadedFile::fake()->create('arquivo.xlsx', 5121, 'application/zip'),
        'path' => 'planilhas/antiga.xlsx',
    };

    Livewire::actingAs(User::factory()->create()->assignRole('Super Administrador'))
        ->test(ListEquipeTrabalhos::class)
        ->mountAction('importTeamSpreadsheet')
        ->set('mountedActions.0.data.planilha', [$file])
        ->assertHasErrors(['mountedActions.0.data.planilha'])
        ->call('callMountedAction')
        ->assertHasErrors(['mountedActions.0.data.planilha']);

    expect(EquipeTrabalho::count())->toBe(0);
})->with(['format', 'extension', 'size', 'path']);

it('rechecks contacts after the preview and rolls back the whole spreadsheet on conflict', function () {
    $this->workbook = teamWorkbook([['Ana Lima 01/12/1993', '47999991122'], ['Bia Costa 25/06/1988', '47999992233']]);
    $upload = UploadedFile::fake()->createWithContent('respostas.xlsx', file_get_contents($this->workbook));
    $page = Livewire::actingAs(User::factory()->create()->assignRole('Super Administrador'))
        ->test(ListEquipeTrabalhos::class)->mountAction('importTeamSpreadsheet')
        ->set('mountedActions.0.data.planilha', [$upload])
        ->assertMountedActionModalSee('Novas inscrições a importar: 2');

    EquipeTrabalho::create(['nome' => 'Existente', 'form_data' => ['telefone_contato' => '47999992233']]);

    $page->callMountedAction()->assertHasErrors(['mountedActions.0.data.planilha'])
        ->assertMountedActionModalSee('Contatos já cadastrados com outra identificação nas linhas 3');
    expect(EquipeTrabalho::sole()->nome)->toBe('Existente');
});

it('refuses a previously opened import after the account loses its super admin role', function () {
    $user = User::factory()->create()->assignRole(['Super Administrador', 'Administrador']);
    $user->givePermissionTo(['view_any_equipe::trabalho', 'create_equipe::trabalho']);
    $this->workbook = teamWorkbook([['Ana Lima 01/12/1993', '47999991122']]);
    $upload = UploadedFile::fake()->createWithContent('respostas.xlsx', file_get_contents($this->workbook));
    $page = Livewire::actingAs($user)->test(ListEquipeTrabalhos::class)
        ->mountAction('importTeamSpreadsheet')
        ->set('mountedActions.0.data.planilha', [$upload])
        ->assertMountedActionModalSee('1 família, 1 integrante, 1 data de nascimento e 1 link de foto.');

    $user->removeRole('Super Administrador');
    $page->call('callMountedAction');

    expect(EquipeTrabalho::count())->toBe(0);
});
