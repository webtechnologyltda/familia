---
title: Equipe de trabalho e grupos
description: Consulte e cadastre inscrições da equipe, organize os grupos e vincule voluntários.
sources: ["app/Filament/Resources/EquipeTrabalhoResource.php", "app/Filament/Resources/EquipeTrabalhoResource/**", "app/Filament/Resources/GrupoEquipeTrabalhos/**"]
---

# Equipe de trabalho e grupos

Em **Gestão Acampamento**, abra **Inscrições - Equipe de Trabalho** para acompanhar inscrições ou **Grupos de equipe de trabalho** para organizar funções como cozinha e liturgia. As duas opções são exibidas quando a equipe está habilitada em **Configurações Gerais** e o perfil tem acesso.

## Localizar uma inscrição de equipe {#localizar-uma-inscricao-de-equipe}

1. Na lista, digite o código ou parte do sobrenome em **Pesquisar**.
2. Confira **Integrantes**, **Telefones**, **Cidade**, **Status** e **Grupo**. Para saber o significado de um ícone de situação, passe o ponteiro sobre ele.
3. Clique no sobrenome para abrir a ficha. Clicar no telefone leva ao WhatsApp.

![Lista de inscrições da equipe com registros de demonstração e os grupos atribuídos](./_assets/equipe-lista.webp)

O status começa como **Pendente**. Depois da conferência da equipe, uma pessoa com permissão pode marcar **Aprovado** ou **Cancelado** na edição.

## Cadastrar uma inscrição de equipe {#cadastrar-uma-inscricao-de-equipe}

1. Em **Inscrições - Equipe de Trabalho**, clique em **Criar Inscrição - Equipe de Trabalho** acima da lista.
2. Em **Informação da Inscrição**, escolha o status e anote em **Observações** o que a coordenação precisa saber.
3. Se o grupo já estiver definido, pesquise e escolha em **Grupo da equipe**.
4. Preencha sobrenome, foto, telefones e dados da paróquia ou comunidade, quando disponíveis.
5. Preencha os dados de cada integrante, incluindo a data de nascimento, o vínculo com o responsável, o tamanho da camiseta e as respostas sobre saúde e participação anterior. Clique em **Adicionar familiar** para incluir outro integrante.
6. Informe o CEP, confira a rua, o bairro, a cidade e o estado e digite o número da residência. Complete manualmente os dados que faltarem.
7. Clique em **Criar**. Volte à lista e confira se a inscrição aparece com o status e o grupo esperados.

## Abrir a ficha de equipe {#abrir-a-ficha-de-equipe}

1. Abra a inscrição pelo sobrenome na lista de **Inscrições - Equipe de Trabalho**.
2. Confira **Status da Inscrição**, **Observações** e **Grupo da equipe** na parte superior do formulário.
3. Revise os contatos, integrantes e o endereço na própria ficha. Clique em um telefone para abrir uma conversa no WhatsApp.
4. Use **Editar inscrição** para corrigir os dados. Se a opção **Exportar inscrição** estiver disponível, confira como selecionar campos em [Relatórios e exportações](relatorios.md).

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
