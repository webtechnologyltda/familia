---
title: 'Categorias de lançamento'
description: 'Como organizar receitas, despesas e doações por nome, cor, ícone e valor sugerido.'
sources: ["app/Filament/Resources/CategoriaLancamentoResource.php", "app/Models/CategoriaLancamento.php", "app/Policies/CategoriaLancamentoPolicy.php", "app/Support/Financeiro/CategoryBadge.php", "resources/views/components/financial-category.blade.php", "resources/views/filament/app/components/icon-preview.blade.php"]
---

# Categorias de lançamento

As categorias ajudam a agrupar valores nos lançamentos, nos filtros e nos gráficos. Cada uma tem um tipo, uma cor e um ícone exibido onde é usada.

## Encontrar uma categoria {#encontrar-uma-categoria}

1. No menu, abra **Financeiro → Categorias de Lançamento**.
2. Digite parte do nome em **Pesquisar**.
3. Se quiser restringir a lista, filtre por **Tipo** ou por **Ativa**.
4. Confira o **Valor padrão** e a coluna **Lançamentos**, que indica quantos registros usam aquela categoria.

![Lista de categorias de lançamento com ícones, tipos e valores de demonstração](./_assets/financeiro-categorias.webp)

## Cadastrar uma categoria {#cadastrar-uma-categoria}

1. Na lista, clique no botão **+**, no alto da tela. O nome da ação é **Nova categoria**.
2. Em **Nome**, escreva como a categoria deve aparecer na seleção de itens. Por exemplo, “Transporte”.
3. Em **Tipo**, escolha **Receita**, **Despesa** ou **Doação** de acordo com o uso.
4. Em **Valor padrão**, informe o valor que costuma ser usado. Se cada operação tiver um preço diferente, mantenha **0,00** para preencher manualmente o valor dos novos itens.
5. Deixe **Categoria ativa** ligada se ela já puder ser usada.
6. Em **Visual**, escolha **Cor** e **Ícone**. A prévia mostra o ícone como ele aparecerá no painel, em branco sobre fundos escuros e em tom escuro sobre fundos claros.
7. Clique em **Criar** e procure a categoria na tabela.

Exemplo simulado. Se o preço de transporte varia a cada compra, crie **Transporte** como **Despesa** e mantenha o **Valor padrão** em R$ 0,00. O financeiro poderá informar o valor de cada comprovante ao criar o lançamento.

## Editar uma categoria {#editar-uma-categoria}

1. Procure a categoria e clique no ícone **Editar**.
2. Altere os campos disponíveis, confira a prévia e clique em **Salvar alterações**.
3. Para tirar uma categoria da seleção de novos lançamentos e preservar o histórico, desligue **Categoria ativa** e salve.
4. Se precisar usar a categoria novamente, localize-a pelo filtro **Ativa → Inativas**, edite e ligue **Categoria ativa**.

As categorias de inscrição e de contribuição da equipe fazem parte do sistema. Elas têm valores por integrante definidos em **Configurações Gerais → Valores por integrante**. Na página de categoria você pode conferir as tarifas e ajustar a identificação visual conforme seu acesso.

A exclusão depende da permissão da conta. Quando é permitida, os lançamentos e itens associados são preservados, com o campo de categoria retirado. Para manter a classificação nos registros existentes, use a desativação.

Volte a [Lançamentos financeiros](financeiro-lancamentos.md) para selecionar a categoria num item.
