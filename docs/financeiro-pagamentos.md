---
title: 'Pagamentos das inscrições'
description: 'Como receber uma inscrição, registrar pagamentos parciais e conferir o saldo de cada cobrança.'
sources: ["app/Filament/Resources/LancamentoResource/Pages/ListLancamentos.php", "app/Actions/AllocateFamilyPayment.php", "app/Actions/RegisterLedgerPayment.php"]
---

# Pagamentos das inscrições

**Receber por inscrição** registra o dinheiro recebido em uma cobrança que já existe. Use a mesma ação para pagamentos integrais, parciais e valores destinados a mais de uma inscrição.

## Receber por inscrição {#receber-por-inscricao}

1. Confira o comprovante, o valor e a inscrição a que o dinheiro se refere.
2. Abra **Financeiro → Lançamentos** e clique no botão com ícone de dinheiro. O nome da ação é **Receber por inscrição**.
3. Selecione a **Forma de pagamento** usada de fato. As opções são **Pix**, **Dinheiro** e **Cartão**. Para cartão, preencha **Parcelas no cartão** com a quantidade registrada na maquininha.
4. Em **Rateio por inscrição**, abra **Cobrança em aberto** e procure pelo nome ou pelo código que aparece na lista. Confira a descrição, o valor **Pago** e o **Saldo** para escolher a cobrança correta.
5. Em **Valor recebido**, informe quanto desse pagamento pertence à inscrição. Para quitar a cobrança, informe o mesmo valor que aparece em **Saldo**.
6. Confira os dados e clique em **Enviar**. Aguarde a mensagem **Pagamento registrado**.
7. Localize a cobrança em **Lançamentos principais**. Abra os detalhes e compare o **Valor total**, **Já pago** e **Saldo em aberto**.

Se a cobrança não aparecer, consulte o lançamento pelo nome da família e confira se ele já está pago ou cancelado. Uma nova receita criada à parte mantém a cobrança existente em aberto.

Na simulação abaixo, a cobrança tem saldo de R$ 700,00 e o valor recebido por Pix é de R$ 150,00. Depois de registrar esse recebimento, restam R$ 550,00.

![Janela Receber por inscrição com Pix de R$ 150,00 para a cobrança de uma família de demonstração](./_assets/financeiro-rateio.webp)

## Conferir um pagamento parcial {#conferir-um-pagamento-parcial}

1. Para registrar uma entrada parcial, siga **Receber por inscrição** e informe somente o valor que entrou.
2. Volte para a lista de lançamentos e procure a cobrança original.
3. Veja **Parcialmente pago** no status. Compare **Já pago** com o valor registrado e confira o **Saldo em aberto**.
4. Abra **Detalhes do lançamento** e localize **Histórico de pagamentos**. Compare a data, a forma de pagamento e o valor de cada linha com os comprovantes.
5. Quando chegar um novo pagamento, abra **Receber por inscrição** novamente e selecione a mesma cobrança. Ao quitar o saldo, a cobrança passa a **Pago**.

No exemplo do Pix de R$ 150,00, a ficha da cobrança mostra **Valor total** de R$ 700,00, **Já pago** de R$ 150,00 e **Saldo em aberto** de R$ 550,00. Ao receber os R$ 550,00 restantes, registre o novo recebimento na mesma cobrança. O saldo vai a R$ 0,00 e a inscrição da família passa a **Pago**.

![Cobrança após receber o Pix, com status Parcialmente pago, saldo de R$ 550,00 e o recebimento no histórico](./_assets/financeiro-rateio-resultado.webp)

Para localizar somente os registros gerados por recebimentos parciais, abra **Filtros** e escolha **Pagamentos vinculados** em **Exibição**. Quando estiver no detalhe de um desses registros, o campo **Lançamento de origem** leva de volta à cobrança.

Na tela de exemplo, o valor já pago corresponde a R$ 75,00 de um lançamento de R$ 200,00. A mesma leitura vale para uma cobrança de inscrição.

![Detalhe de um lançamento de demonstração com total de R$ 200,00, R$ 75,00 já pagos e saldo de R$ 125,00](./_assets/financeiro-parcial.webp)

## Dividir um recebimento entre inscrições {#dividir-um-recebimento-entre-inscricoes}

Use este caminho quando um único pagamento quitar ou reduzir cobranças de várias inscrições e todas usarem a mesma forma de pagamento.

1. Abra **Receber por inscrição** e escolha a forma de pagamento.
2. Selecione a primeira cobrança e informe a parte que pertence a ela.
3. Clique em **Adicionar em rateio por inscrição** para inserir uma linha para cada outra cobrança.
4. Confira se cada cobrança foi escolhida apenas uma vez, se nenhum valor excede o saldo correspondente e se a soma das linhas bate com o valor recebido.
5. Clique em **Enviar** e confira cada cobrança. Os registros criados juntos recebem um código de lote em comum.

Exemplo simulado. Um Pix de R$ 350,00 pode ser dividido em R$ 200,00 para uma inscrição e R$ 150,00 para outra. Para quem pagou uma parte em Pix e outra em dinheiro, registre uma operação por forma de pagamento.

## Consultar os lançamentos na ficha da família {#consultar-os-lancamentos-na-ficha-da-familia}

1. Se seu perfil tiver acesso às fichas, abra **Famílias** e localize a inscrição pelo sobrenome ou código.
2. Na **Ficha de inscrição**, confira o **Valor do integrante** e o total da inscrição quando eles aparecerem. Os valores usam a tarifa configurada para cada faixa de idade.
3. Em **Lançamentos vinculados**, clique na cobrança ou no registro de pagamento que deseja conferir.
4. No detalhe, compare o histórico e o saldo. **Voltar** no navegador retorna à ficha da família.

**Criar lançamento** abre uma nova movimentação vinculada. Para registrar o dinheiro de uma cobrança que já aparece ali, use **Receber por inscrição**. Se a inscrição for cancelada, confira os valores que já entraram. A ação **Cancelar inscrição** na lista de famílias atualiza a inscrição, e qualquer devolução precisa ser tratada separadamente pelo financeiro.

Para pagamentos no cartão, continue em [Recebimentos de cartão](financeiro-cartoes.md).
