---
title: Relatórios e exportações
description: Escolha o relatório, aplique filtros, consulte a prévia e baixe o arquivo.
sources: ["app/Filament/Pages/FamilyReports.php", "app/Filament/Actions/ExportRegistrationData.php", "app/Support/Reports/FamilyReportType.php"]
---

# Relatórios e exportações

Abra **Relatórios → Relatórios das famílias**. A **Central de relatórios** apresenta os modelos disponíveis para o seu perfil. Use a ficha ou a lista de inscrições para escolher pessoas específicas e selecionar campos antes de gerar um arquivo.

## Escolher o relatório {#escolher-o-relatorio}

| O que você precisa consultar | Modelo de relatório |
| --- | --- |
| Ficha de cada família | **Fichas por família** |
| Distribuição, composição e identificação de tribos | **Quadrante por tribo** ou **Composição das tribos** |
| Telefones para contato | **Contatos** |
| Situações ainda aguardando ação e dados a revisar | **Pendências operacionais** ou **Qualidade cadastral** |
| Vagas e quantidade de pessoas | **Capacidade e ocupação** |
| Quantidades e tamanhos de camisetas | **Materiais e camisetas** |
| Medicamentos e cuidados registrados | **Enfermagem** |
| Relação de pagamentos e check-in | **Pagamentos e presença** |
| Inscrições com pagamento pendente | **Inscrições pendentes de pagamento** |
| Totais e resumo para controle de caixa | **Fechamento financeiro** ou **Prestação de contas** |

## Consultar uma prévia {#consultar-uma-previa}

1. Em **Modelo de relatório**, escolha o assunto.
2. Se o modelo oferecer filtros, escolha uma ou mais opções em **Tribo**. Para incluir todas, deixe o campo sem seleção.
3. Em **Presença**, escolha **Todas as famílias**, **Confirmada** ou **Pendente**. Essa escolha trata do check-in. Para acompanhar o pagamento, use um dos modelos financeiros.
4. Clique em **Consultar prévia** ou **Abrir prévia e imprimir**, conforme o botão disponível.
5. Confira o título, os filtros e os nomes na prévia. Para corrigir um filtro, volte à central antes de imprimir ou baixar.
6. Em **Contatos** ou **Inscrições pendentes de pagamento**, clique em um telefone da prévia para abrir o WhatsApp.

![Central de relatórios com modelo, filtros de tribo e presença, prévia e exportação](./_assets/relatorios-lista.webp)

**Exemplo.** Para preparar a separação das camisetas da tribo Azul, selecione **Materiais e camisetas**, escolha **Azul** em **Tribo** e mantenha **Todas as famílias**. Na prévia, confira a quantidade por tamanho antes de pedir as camisetas.

## Exportar um relatório da central {#exportar-um-relatorio-da-central}

1. Escolha o modelo e os filtros. Consulte a prévia para confirmar o conjunto de dados.
2. Clique em **Exportar fichas em PDF** ou **Exportar relatório**, conforme o modelo.
3. Quando aparecerem as opções **Incluir informações de saúde** ou **Incluir informações de pagamento**, marque somente o necessário para o uso do arquivo. Alguns relatórios exigem a confirmação por tratarem dessas informações.
4. Clique em **Solicitar exportação**. Você pode continuar trabalhando enquanto o painel prepara o arquivo.
5. Abra o sino de notificações. Ao receber **Exportação pronta**, clique em **Baixar arquivo**. Confira se o arquivo contém o modelo e o recorte corretos antes de compartilhar.

Se só aparecer a opção de prévia, o perfil disponível permite a consulta daquele relatório. Para acompanhar caixa, valores pendentes e prestação de contas, consulte [Relatórios financeiros](financeiro-relatorios.md).

## Exportar inscrições selecionadas {#exportar-inscricoes-selecionadas}

1. Em **Famílias** ou **Inscrições - Equipe de Trabalho**, procure a ficha. Para exportar só uma inscrição, abra a ficha e clique em **Exportar inscrição**.
2. Para exportar várias inscrições, marque as linhas na lista e escolha **Exportar inscrições** nas ações da seleção.
3. Escolha **Planilha Excel** para trabalhar os dados em colunas ou **Ficha em PDF** para ler ou imprimir as fichas.
4. Abra os grupos de campos e marque o que precisa. Confira se a seleção inclui sobrenome, contato ou outros dados necessários para sua tarefa.
5. Se quiser repetir a seleção em solicitações futuras, marque **Usar estes campos como padrão nas próximas exportações**.
6. Clique em **Gerar arquivo**. Use **Baixar arquivo** na notificação que confirmar a conclusão. Compartilhe informações pessoais apenas com as pessoas que precisam delas para o trabalho.
