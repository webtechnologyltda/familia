---
title: Lançamentos, pagamentos e repasses de cartão
description: Entenda como a equipe autorizada registra movimentações, acompanha pagamentos parciais e confere o caixa.
sources: ["app/Actions/DeleteLancamento.php", "app/Filament/Resources/LancamentoResource.php", "app/Filament/Pages/FinancialDashboard.php", "app/Filament/Resources/LancamentoResource/**", "app/Filament/Resources/RecebimentoCartaos/**", "app/Actions/AllocateFamilyPayment.php", "app/Policies/LancamentoPolicy.php"]
---

# Lançamentos, pagamentos e repasses de cartão

No painel, as ações disponíveis dependem das permissões da conta. Alterações de pagamento ficam a cargo dos perfis **Financeiro** e **Super Administrador**.

## Como registrar um lançamento

1. Em **Financeiro → Lançamentos**, use **Criar lançamento**.
2. Preencha a descrição e a data. Escolha **Receita**, **Despesa** ou **Doação**. Indique o status e a forma de pagamento de acordo com a movimentação.
3. Informe o nome, a categoria e o valor de cada item. Use **Adicionar item** quando a movimentação tiver mais de uma linha.
4. Confira o total com o documento da operação. Anexe os comprovantes necessários em **Comprovantes** e salve. Nos detalhes do lançamento, abra o comprovante pelo número mostrado na lista.

Para registrar várias movimentações independentes de uma vez, use **Registrar lançamentos em lote**. Revise os itens e os valores de cada operação antes de enviar o lote.

Na edição, consulte **Já pago** e **Saldo em aberto** no início do formulário. Para um lançamento associado a uma inscrição, o cartão **Inscrição vinculada** identifica a ficha para os perfis autorizados. Se aparecer a ilustração da equipe no lugar da foto, confira a família pelo código e pelo sobrenome. Use **Ver ficha da inscrição** para consultá-la em outra aba com a edição aberta.

## Como excluir vários lançamentos

Somente **Financeiro** e **Super Administrador** podem usar **Excluir em lote** em **Financeiro → Lançamentos**. Confira as linhas selecionadas antes de confirmar. A exclusão é definitiva e inclui itens, repasses, pagamentos e estornos vinculados.

Para o perfil **Financeiro**, um lançamento vinculado a uma inscrição, pagamento parcial ou estorno impede a exclusão de todo o lote. Retire os registros protegidos da seleção e tente novamente.

## Como registrar um pagamento parcial

1. Em **Lançamentos**, abra **Receber por inscrição**.
2. Selecione a forma de pagamento e a cobrança que já está em aberto.
3. Informe apenas a quantia recebida. Se um pagamento contemplar várias inscrições, indique a parte destinada a cada cobrança no rateio.
4. Após confirmar, abra o lançamento de origem e compare **Valor total**, **Já pago** e **Saldo em aberto**. Consulte **Histórico de pagamentos** para revisar as entradas anteriores.

Quando a família pagar outra parte, registre o novo recebimento pela mesma cobrança. Ao quitar o saldo, a cobrança passa a **Pago**.

## Quando o cartão entra no caixa

Uma família pode ter pago no cartão e o repasse da maquininha ainda estar a caminho. Em **Recebimentos de cartão**, confira **Previsto em**, **Valor** e **Status**. Um repasse identificado como **2/3** é o segundo de três da mesma operação.

Quando a conciliação for manual, compare o repasse com o extrato e use **Conciliar** depois de confirmar que o dinheiro entrou. O repasse passa a **Recebido** e compõe o caixa pela data do recebimento.

## Onde conferir e exportar os totais

- Em **Financeiro → Dashboard**, selecione o período e consulte o **Resumo financeiro**. Os valores esperados do cartão aparecem na agenda de repasses.
- Em **Lançamentos**, filtre e selecione as linhas desejadas para exportar em CSV, se a sua conta tiver essa opção. Baixe o arquivo quando a notificação de exportação pronta aparecer.
- Em **Relatórios das famílias**, escolha um modelo conforme a necessidade de conferência, como **Fechamento financeiro** ou **Inscrições pendentes de pagamento**. As opções de consulta e exportação variam por perfil.
