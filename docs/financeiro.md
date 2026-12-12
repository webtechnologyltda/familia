---
title: 'Operação financeira'
description: 'Onde consultar o caixa, os repasses do cartão e os pagamentos das inscrições.'
sources: ["app/Filament/Pages/FinancialDashboard.php", "app/Support/Dashboard/CardReceivableDashboardData.php", "app/Policies/LancamentoPolicy.php"]
---

# Operação financeira

Abra o grupo **Financeiro** no menu lateral. Se o menu estiver recolhido, passe o ponteiro sobre o ícone para ver o nome do grupo. Seu perfil determina as telas e ações disponíveis.

| Quero fazer isto | Onde começar |
| --- | --- |
| Conferir o saldo em caixa e a previsão do cartão | **Financeiro → Dashboard** |
| Registrar uma compra, receita ou doação | **Financeiro → Lançamentos → Criar lançamento** |
| [Excluir vários lançamentos](financeiro-lancamentos.md#excluir-em-lote) | **Financeiro → Lançamentos → Excluir em lote** |
| Confirmar um valor pago por uma família | **Financeiro → Lançamentos → Receber por inscrição** |
| Cadastrar uma categoria para classificar os itens | **Financeiro → Categorias de Lançamento** |
| Conferir o dinheiro repassado pela maquininha | **Financeiro → Recebimentos de cartão** |
| Consultar pendências de inscrições e o fechamento | **Relatórios → Relatórios das famílias** |

Os perfis **Financeiro** e **Super Administrador** podem operar os pagamentos conforme as permissões da conta. O perfil **Administrador** pode consultar os lançamentos e os recebimentos. Se uma ação estiver indisponível, peça à pessoa responsável pelo painel que confira seu perfil.

## Conferir o caixa {#conferir-o-caixa}

1. Abra **Financeiro → Dashboard**.
2. Em **Início** e **Fim**, informe o período que deseja conferir.
3. Veja os totais no **Resumo financeiro**. O valor em **Receitas em caixa** mostra as entradas classificadas como receita, já considerando os repasses de cartão recebidos. **Despesas** mostra as saídas pagas e **Doações** reúne as entradas classificadas como doação. **Saldo em caixa** corresponde às entradas menos as saídas no recorte escolhido.
4. Confira **Movimentação real do caixa por dia** para localizar a data de uma entrada ou saída.
5. Role até **Lançamentos recentes** para encontrar o registro e abrir seu detalhe. Compare **Valor total**, **Já pago** e **Em aberto**.
6. Se uma venda no cartão já estiver paga e o repasse ainda for esperado, confira **Recebíveis do cartão** e a **Agenda detalhada dos repasses**. O valor entra no caixa na data em que o repasse é marcado como recebido.

Exemplo simulado. A equipe recebeu R$ 300,00 por Pix e registrou R$ 200,00 no cartão. Se a maquininha ainda não repassou esses R$ 200,00, o Pix já está no caixa e o cartão aparece entre os valores a receber.

![Dashboard financeiro com os resumos de caixa e recebimentos de cartão em uma simulação](./_assets/financeiro-painel.webp)

## Usar os filtros {#usar-os-filtros}

1. Defina **Início** e **Fim** para analisar um período.
2. Em **Status**, selecione um ou mais estados. A tela inicia com **Pago** e **Parcialmente pago**.
3. Se precisar, filtre por **Tipo de lançamento**, **Categoria** e **Forma de pagamento**. Confira o que ficou selecionado antes de comparar dois resultados.
4. Para analisar o cartão, use **Situação do repasse** ou **Conciliação do cartão**. Por exemplo, combine **A receber** e **Manual** para ver o que pode precisar de conferência com o extrato.
5. Para voltar à visão geral, limpe as escolhas que restringem o resultado. Se um lançamento pendente ficar fora desta visão, procure-o em **Financeiro → Lançamentos**.

Os gráficos **Valores por categoria** e **Vendas por forma de pagamento** ajudam a identificar de onde vieram os valores. Ao conferir o saldo efetivo, use o **Resumo financeiro**. Para datas e repasses futuros, use **Agenda de repasses do cartão**.

## Roteiro de conferência do financeiro {#roteiro-de-conferencia-do-financeiro}

1. Confira comprovantes e extratos. Registre cada recebimento de inscrição e cada entrada ou saída em **Lançamentos**.
2. Revise o campo **Saldo em aberto** das cobranças parceladas e verifique quais inscrições ainda têm valor pendente.
3. Compare a agenda da maquininha com o extrato. Concilie os repasses manuais que já entraram.
4. Use o **Dashboard** para conferir o caixa do período. Em **Lançamentos**, use o código ou a descrição para encontrar o detalhe de um valor.
5. Quando precisar compartilhar uma conferência com a equipe autorizada, use os [relatórios financeiros](financeiro-relatorios.md) e confira o arquivo antes de enviá-lo.

Continue com os [lançamentos](financeiro-lancamentos.md), os [pagamentos de inscrições](financeiro-pagamentos.md) e os [repasses do cartão](financeiro-cartoes.md).
