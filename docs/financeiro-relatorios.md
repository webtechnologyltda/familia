---
title: 'Relatórios e exportações financeiras'
description: 'Como exportar lançamentos em CSV, consultar relatórios das famílias e localizar arquivos prontos.'
sources: ["app/Filament/Actions/ExportFinancialEntries.php", "app/Filament/Pages/FamilyReports.php", "app/Support/Reports/FamilyReportType.php"]
---

# Relatórios e exportações financeiras

O financeiro tem dois caminhos para conferência. **Lançamentos** permite exportar linhas selecionadas para uma planilha. **Relatórios das famílias** reúne resumos de cobranças, pagamentos e fechamento, conforme o perfil.

## Exportar lançamentos em CSV {#exportar-lancamentos-em-csv}

1. Abra **Financeiro → Lançamentos**.
2. Use a pesquisa e os **Filtros** para localizar os registros. Se o objetivo for conferir pagamentos individuais, escolha **Pagamentos vinculados** em **Exibição**.
3. Marque a caixa de seleção das linhas desejadas. Confira a quantidade selecionada antes de exportar.
4. Use **Exportar CSV** nas ações aplicáveis à seleção.
5. Aguarde **Exportação pronta** na caixa de notificações do painel. Clique em **Baixar arquivo**.
6. Abra o CSV em um programa de planilhas, como Excel ou LibreOffice Calc. Confira os cabeçalhos, a quantidade de linhas e os valores antes de usar o arquivo.

Você pode continuar usando o painel enquanto a exportação estiver em processamento. Quando a notificação informar que a exportação falhou, peça à pessoa responsável pelo painel que verifique o ocorrido.

## Consultar os relatórios das famílias {#consultar-os-relatorios-das-familias}

1. Abra **Relatórios → Relatórios das famílias**.
2. Em **Modelo de relatório**, selecione a opção que corresponde à conferência.
3. Quando disponíveis, selecione **Tribo** e **Presença** para limitar as inscrições exibidas. **Prestação de contas** e **Fechamento financeiro** são relatórios gerais e abrem sem esses filtros.
4. Clique em **Consultar prévia** ou **Abrir prévia e imprimir**, conforme a opção exibida.
5. Confira os dados. Para baixar o arquivo, clique em **Exportar relatório** se seu perfil tiver essa opção.
6. Quando aparecer **Incluir informações de pagamento**, marque a caixa para autorizar a inclusão no relatório selecionado. Clique em **Solicitar exportação**.
7. Aguarde a notificação **Exportação pronta** e clique em **Baixar arquivo**.

![Tela Relatórios das famílias com a seleção do modelo e os controles de consulta e exportação](./_assets/relatorios-lista.webp)

| Modelo | Use para |
| --- | --- |
| **Fechamento financeiro** | Conferir as movimentações e o saldo realizado, além dos valores a receber e a pagar. |
| **Prestação de contas** | Preparar a conferência consolidada das receitas, despesas e repasses. |
| **Inscrições pendentes de pagamento** | Localizar famílias com valores pendentes e conferir o saldo que falta receber. |
| **Pagamentos e presença** | Conferir a situação da cobrança junto da presença das famílias. |

Alguns perfis têm acesso à prévia e deixam a exportação das inscrições a cargo de outro perfil autorizado. Use os arquivos para a finalidade da conferência e compartilhe-os apenas com quem precisa dos dados.

## Conferir os valores antes do fechamento {#conferir-os-valores-antes-do-fechamento}

1. Em **Inscrições pendentes de pagamento**, localize as famílias que ainda têm saldo.
2. Abra **Financeiro → Lançamentos** para verificar cobranças específicas pelo código ou sobrenome e conferir **Já pago** e **Saldo em aberto**.
3. Em **Recebimentos de cartão**, compare repasses esperados e recebidos com o extrato da maquininha.
4. Confira o **Dashboard** no período desejado. Use o relatório geral e a exportação dos lançamentos para detalhar os números quando necessário.
