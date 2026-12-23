---
title: Tribos
description: Crie tribos, defina a cor da bandeira e distribua famílias e voluntários.
sources: ["app/Filament/Resources/TriboResource.php", "app/Filament/Resources/TriboResource/**", "app/Filament/Resources/CampistaResource/CampistaTable.php"]
---

# Tribos

Abra **Gestão Acampamento → Tribos**. Cada tribo tem nome e cor. A bandeira com a cor escolhida identifica a tribo na ficha e no seletor de famílias.

## Cadastrar uma tribo {#cadastrar-uma-tribo}

1. Na lista de **Tribos**, clique em **Criar tribo** acima da tabela.
2. Em **Nome da tribo**, informe o nome combinado com a coordenação. Exemplo **Azul**.
3. Clique no seletor de **Cor da tribo** e escolha a cor. Se a equipe passou um código de cor, pode digitá-lo no campo.
4. Clique em **Criar**. Confira a tribo na lista e abra a edição para vincular as famílias.

## Editar uma tribo {#editar-uma-tribo}

1. Encontre a tribo na lista e clique em **Editar**.
2. Atualize o nome ou a cor e clique em **Salvar alterações**.
3. Confira **Famílias da tribo**. Se a gestão de equipe estiver habilitada, consulte também **Equipe de trabalho da tribo** conforme seu acesso.
4. Se precisar excluir a tribo, use **Excluir** na edição e confira a confirmação. Antes disso, use as listas da edição para verificar os vínculos e reatribua as famílias e os voluntários que precisarem de outro grupo.

![Edição de uma tribo azul com as inscrições fictícias vinculadas abaixo do formulário](./_assets/tribos-vinculo.webp)

## Vincular famílias em uma tribo {#vincular-familias-em-uma-tribo}

1. Abra a edição da tribo que receberá as famílias.
2. Em **Famílias da tribo**, clique em **Vincular famílias** para abrir a tabela de seleção.
3. Em **Buscar por família ou código**, pesquise uma inscrição. Confira as colunas **Família**, **Tribo atual** e **Status**.
4. Marque as famílias desejadas. A tabela inclui famílias sem tribo e famílias de outras tribos. Se escolher uma família que já tem tribo, ela será transferida.
5. Confira a contagem de registros selecionados e clique em **Vincular selecionadas**.
6. Confira os nomes em **Famílias da tribo**. Clique no sobrenome ou no ícone **Visualizar inscrição** para confirmar a bandeira na ficha.

![Janela com a busca de famílias fictícias, a tribo atual e duas inscrições marcadas para vínculo](./_assets/tribos-selecao.webp)

**Exemplo de distribuição.** Abra a tribo Azul, pesquise **Oliveira**, confira o código e marque a inscrição. Procure **Pereira** e selecione a segunda família. Revise a seleção e conclua o vínculo.

## Mudar a tribo pela lista de famílias {#mudar-a-tribo-pela-lista-de-familias}

1. Abra **Gestão Acampamento → Famílias** e pesquise pelo código ou sobrenome.
2. Na coluna **Tribo**, abra o seletor da família. Escolha a nova tribo pela bandeira e pelo nome.
3. Para deixar a família sem tribo, limpe o seletor pelo **X**, quando disponível.
4. Confira a bandeira na lista ou abra a ficha para verificar o vínculo.

## Vincular voluntários a uma tribo {#vincular-voluntarios-a-uma-tribo}

1. Abra a edição da tribo e localize **Equipe de trabalho da tribo**.
2. Clique em **Vincular servo**. Busque pelo nome da inscrição ou pelas observações e escolha os servos que devem ficar com a tribo.
3. Clique em **Vincular**. Confirme os nomes na tabela. As famílias da equipe sem foto aparecem com a mesma ilustração.
4. Para retirar alguém da tribo, clique em **Desvincular da tribo** na linha e confirme. A inscrição da equipe continua disponível.

A seleção apresenta inscrições de grupos cujo nome contém **Servo**. Se alguém faltar, confira o **Grupo da equipe** antes de procurar novamente.
