---
title: 'Recebimentos de cartão'
description: 'Como acompanhar os repasses da maquininha, conferir o extrato e conciliar valores.'
sources: ["app/Filament/Resources/RecebimentoCartaos/Tables/RecebimentoCartaosTable.php", "app/Enums/CardReceiptStatus.php", "app/Filament/Pages/GeneralSettingsPage.php"]
---

# Recebimentos de cartão

Uma venda no cartão tem a data do pagamento do participante e a data em que a maquininha repassa o dinheiro. O painel gera os repasses conforme as regras configuradas. O valor do cartão entra no caixa quando o repasse fica **Recebido**.

## Acompanhar os repasses {#acompanhar-os-repasses}

1. Abra **Financeiro → Recebimentos de cartão**.
2. Busque pela descrição do lançamento ou confira as linhas em ordem de **Previsto em**.
3. Leia o campo **Repasse**. O indicador **2/3** significa o segundo de três repasses esperados para aquela operação.
4. Veja o **Valor**, a coluna **Conciliação** e o **Status**. **Recebido em** mostra quando o repasse foi registrado no caixa.
5. Use os filtros **Status**, **Conciliação** ou **Vencidos a receber** para localizar o que precisa de atenção.

![Lista de recebimentos de cartão com a data prevista, o valor e a situação de cada repasse](./_assets/financeiro-cartao.webp)

| Status | Como acompanhar |
| --- | --- |
| **Aguardando pagamento** | O lançamento de origem ainda aguarda confirmação de pagamento. |
| **A receber** | O pagamento foi registrado e o repasse tem uma data prevista. |
| **Recebido** | O repasse foi conciliado e aparece no caixa. |
| **Cancelado** | O repasse foi cancelado. |

Em **Financeiro → Dashboard**, **Agenda detalhada dos repasses** mostra as previsões e **Recebido da maquininha** resume os repasses que já entraram.

## Ver os detalhes do repasse {#ver-os-detalhes-do-repasse}

1. Encontre o repasse na tabela e clique no ícone de olho, chamado **Visualizar**.
2. Em **Repasse da maquininha**, confira o lançamento, o número do repasse, o valor e as datas.
3. Veja **Conciliado por** e **Observação** se precisar localizar quem registrou o recebimento ou entender a conferência realizada.
4. Para ver os demais repasses da mesma venda, pesquise pela descrição do lançamento ou abra o lançamento em **Financeiro → Lançamentos** e consulte **Repasses do cartão**.

## Conciliar um repasse {#conciliar-um-repasse}

Conciliar é conferir se o dinheiro entrou e registrar essa data no painel. Para um repasse manual, tenha o extrato da conta ou da maquininha ao lado.

1. Encontre na tabela a linha com status **A receber**.
2. Compare o lançamento, o número do repasse e o valor com o extrato.
3. Clique no botão com um sinal de confirmação dentro de um círculo, na linha do repasse correto. O nome da ação é **Conciliar**.
4. Em **Recebido em**, indique a data e hora correspondentes ao crédito. Se necessário, preencha **Observação**.
5. Confirme a ação. Após a mensagem **Repasse conciliado e incluído no caixa**, confira o status **Recebido**.
6. Para conferir o caixa atualizado, abra **Financeiro → Dashboard** e inclua a data do recebimento no período filtrado.

Exemplo simulado. Uma venda de R$ 360,00 gera três repasses de R$ 120,00. Ao confirmar no extrato a entrada do segundo repasse, concilie a linha **2/3**. O painel inclui esses R$ 120,00 no caixa e mantém os demais repasses com seus próprios status.

Se conciliou a linha errada, clique em **Desfazer** no repasse marcado como **Recebido**, preencha a **Justificativa** e confirme. O repasse volta a **A receber** e seu valor sai do caixa até que seja conciliado novamente.

Em **Automática na data prevista**, o painel registra o recebimento ao processar a agenda. Se o extrato divergir da previsão, confira a linha e corrija a conciliação com seu perfil autorizado.

## Revisar uma venda antiga {#revisar-uma-venda-antiga}

1. Em **Financeiro → Lançamentos**, clique em **Filtros** e marque **Cartão aguardando revisão**.
2. Localize a venda e compare os dados com o comprovante original da maquininha.
3. Clique em **Revisar cartão** na linha da venda.
4. Informe a **Data original da venda** e o **Número de parcelas**. Confirme a revisão.
5. Confira a mensagem **Regra de cartão aplicada**. Abra **Recebimentos de cartão** para verificar a previsão gerada.

## Configurar a regra da maquininha {#configurar-a-regra-da-maquininha}

1. Com acesso autorizado, abra **Configurações → Configurações Gerais** e encontre **Recebimentos de cartão**.
2. Preencha **Máximo de parcelas** com a quantidade aceita pela operação.
3. Em **Regra de repasse**, escolha **Valor total no mesmo dia**, **Valor total após um prazo** ou **Um repasse por parcela**, de acordo com o contrato da maquininha.
4. Selecione **Dias corridos** ou **Dias úteis (segunda a sexta)** em **Contagem de dias**. Informe os **Dias até o primeiro repasse** e os **Dias entre repasses**.
5. Escolha se a conciliação será **Manual** ou **Automática na data prevista** e clique em **Salvar configurações**.
6. Valide a previsão de um lançamento de cartão seguinte com as condições da maquininha.

Para conferir entradas que já foram realizadas, veja [Conferir o caixa](financeiro.md#conferir-o-caixa).
