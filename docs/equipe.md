---
title: Equipe de trabalho e grupos
description: Consulte e cadastre inscrições da equipe, organize os grupos e vincule voluntários.
sources: ["app/Filament/Resources/EquipeTrabalhoResource.php", "app/Filament/Resources/EquipeTrabalhoResource/**", "app/Filament/Resources/GrupoEquipeTrabalhos/**", "app/Filament/Actions/ImportTeamSpreadsheet.php", "app/Console/Commands/ImportTeamResponses.php", "app/Support/EquipeTrabalho/**"]
---

# Equipe de trabalho e grupos

Em **Gestão Acampamento**, abra **Inscrições - Equipe de Trabalho** para acompanhar inscrições ou **Grupos de equipe de trabalho** para organizar funções como cozinha e liturgia. As duas opções são exibidas quando a equipe está habilitada em **Configurações Gerais** e o perfil tem acesso.

## Localizar uma inscrição de equipe {#localizar-uma-inscricao-de-equipe}

1. Na lista, digite o código ou parte do sobrenome em **Pesquisar**.
2. Confira **Integrantes**, **Telefones**, **Formações**, **Vivência**, **Funções desejadas**, **Status** e **Grupo**. Para saber o significado de um ícone de situação, passe o ponteiro sobre ele.
3. Clique no sobrenome para abrir a ficha. Clicar no telefone leva ao WhatsApp.

![Lista de inscrições da equipe com registros de demonstração e os grupos atribuídos](./_assets/equipe-lista.webp)

O status começa como **Pendente**. Depois da conferência da equipe, uma pessoa com permissão pode marcar **Aprovado** ou **Cancelado** na edição.

## Cadastrar uma inscrição de equipe {#cadastrar-uma-inscricao-de-equipe}

1. Em **Inscrições - Equipe de Trabalho**, clique em **Criar Inscrição - Equipe de Trabalho** acima da lista.
2. Em **Informação da Inscrição**, escolha o status e anote em **Observações** o que a coordenação precisa saber.
3. Se o grupo já estiver definido, pesquise e escolha em **Grupo da equipe**.
4. Em **Família e contato**, preencha o sobrenome, o e-mail e os telefones. A foto é opcional. Até que você envie uma foto, o painel mostra uma ilustração da equipe.
5. Informe o nome completo e a data de nascimento de cada pessoa em campos separados. Clique em **Adicionar integrante** para incluir outra pessoa.
6. Em **Disponibilidade e experiência**, informe a participação nas formações e na vivência. Registre as edições, as funções anteriores, as preferências e o momento mais marcante. Cada opção fica separada das demais.
7. Clique em **Criar**. Volte à lista e confira se a inscrição aparece com o status e o grupo esperados.

## Abrir a ficha de equipe {#abrir-a-ficha-de-equipe}

1. Abra a inscrição pelo sobrenome na lista de **Inscrições - Equipe de Trabalho**.
2. Confira **Status da Inscrição**, **Observações** e **Grupo da equipe** na parte superior do formulário.
3. Revise contatos, integrantes e respostas. Clique em um telefone com DDD para abrir o WhatsApp. As fichas anteriores ao formulário de 2027 mantêm os campos originais.
4. Use **Editar inscrição** para corrigir os dados. Se a opção **Exportar inscrição** estiver disponível, confira como selecionar campos em [Relatórios e exportações](relatorios.md).

## Importar a planilha da equipe {#importar-a-planilha-da-equipe}

Somente o **Super Administrador** pode importar as respostas do formulário de 2027.

1. Em **Inscrições - Equipe de Trabalho**, clique em **Importar equipe**. Se o módulo estiver desativado, use esse botão em **Configurações → Configurações Gerais**.
2. Selecione o arquivo **.xlsx** de até 5 MB. Mantenha as perguntas originais nas colunas de A a L da primeira aba.
3. Confira quantas inscrições são novas e quantas já existem. A prévia indica as linhas com dados incompletos. Até aqui, nada foi gravado.
4. Clique em **Confirmar importação**. Ao cadastrar novas famílias, o painel habilita a equipe e encerra as inscrições públicas da equipe. A importação não envia notificações.

Se aparecer **A carga já foi feita**, feche a janela. As fichas existentes preservam as alterações feitas no painel. Se um telefone principal ou e-mail pertencer a outra resposta, o sistema bloqueia todo o lote. Confira as linhas indicadas e envie a planilha corrigida.

## Conferir respostas importadas

As inscrições importadas começam como **Pendente**, sem cobrança e sem grupo definido. Confira o sobrenome sugerido e a disponibilidade da família. As funções desejadas são preferências. A escolha da equipe é feita em **Grupo da equipe**.

Se a família informou apenas a idade, a data de nascimento fica em branco. Se informou apenas o sobrenome, complete a lista de integrantes na edição. Para consultar uma foto enviada na planilha, use **Abrir foto no Google Drive** com uma conta que tenha acesso ao arquivo.

## Editar uma inscrição de equipe {#editar-uma-inscricao-de-equipe}

1. Abra a ficha e clique em **Editar inscrição**, ou clique na ação de edição na lista.
2. Altere os campos necessários. Para aprovar a inscrição, escolha **Aprovado** em **Status da Inscrição**. Para cancelar, selecione **Cancelado** e informe o motivo em **Observações**.
3. Para mudar a equipe, pesquise e selecione o novo **Grupo da equipe**. A inscrição aparece no grupo escolhido depois de salvar.
4. Clique em **Salvar alterações** e revise o resultado na lista. Para remoção definitiva, o **Super Administrador** tem a opção **Excluir inscrição**. A confirmação informa os dados que serão removidos.

## Organizar os grupos da equipe {#organizar-os-grupos-da-equipe}

Na lista **Grupos de equipe de trabalho**, use **Pesquisar** para localizar o grupo. A coluna **Inscrições** informa quantas inscrições estão associadas a ele. No filtro **Equipe externa**, selecione a classificação do grupo que deseja consultar.

## Cadastrar um grupo da equipe {#cadastrar-um-grupo-da-equipe}

1. Abra **Gestão Acampamento → Grupos de equipe de trabalho** e clique em **Criar Grupo de equipe de trabalho**.
2. Informe o **Nome do grupo**, como **Cozinha**, **Liturgia** ou **Servos**.
3. Em **Tipo de equipe**, selecione **Interna** ou **Externa** segundo a classificação da coordenação. Essa classificação distingue as equipes e suas tarifas.
4. Se quiser, adicione uma **Imagem do grupo** quadrada em PNG, JPG, JPEG ou WebP de até 10 MB.
5. Clique em **Criar**. O grupo passa a estar disponível no campo **Grupo da equipe** das inscrições.

## Editar um grupo da equipe {#editar-um-grupo-da-equipe}

1. Abra **Grupos de equipe de trabalho** e pesquise pelo nome.
2. Clique no ícone **Editar**. Atualize o nome, a imagem ou o tipo do grupo.
3. Clique em **Salvar alterações**. Se alterou o tipo de equipe, confirme com o financeiro antes de usar os valores para novas cobranças.
4. Em **Inscrições da equipe de trabalho**, consulte quem já está vinculado ao grupo.

![Edição de um grupo de demonstração com nome, tipo de equipe e inscrições vinculadas](./_assets/equipe-grupos.webp)

### Vincular uma inscrição pelo grupo

1. Edite o grupo que deve receber a inscrição.
2. Na seção **Inscrições da equipe de trabalho**, clique em **Vincular inscrição**.
3. Pesquise pelo sobrenome ou pelas observações, selecione a inscrição e clique em **Vincular**.
4. Confira a inscrição na tabela do grupo. Para trocar um vínculo, também é possível editar diretamente a inscrição e selecionar o outro **Grupo da equipe**.

### Encontrar um grupo excluído

1. Na lista de grupos, abra os filtros e procure **Excluído**.
2. Use **Com excluídos** para exibir grupos ativos e excluídos ou **Somente excluídos** para ver só aqueles que foram removidos.
3. A opção de exclusão definitiva é restrita. Ao abrir a confirmação, confira o grupo e seus vínculos antes de decidir.

Para associar voluntários a uma tribo, consulte [Tribos](tribos.md).
