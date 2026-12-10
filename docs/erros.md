---
title: Erros e monitoramento
description: Localize erros registrados e consulte as ferramentas de acompanhamento do painel.
sources: ["app/Providers/Filament/AdminPanelProvider.php", "app/Providers/AuthServiceProvider.php", "app/Policies/FilamentExceptionPolicy.php", "app/Models/FilamentException.php", "config/pulse.php", "resources/views/vendor/pulse/dashboard.blade.php", "tests/Feature/MonitoringAccessTest.php"]
---

# Erros e monitoramento

Abra **Tecnologia e Monitoramento → Exceções** quando precisar investigar uma falha no painel. O grupo aparece para as contas do painel com acesso de monitoramento autorizado.

## Consultar um erro {#consultar-um-erro}

1. Anote o horário aproximado, a tela e a ação realizada quando a falha ocorreu.
2. Abra **Exceções**. Os registros mais recentes aparecem primeiro. Use a pesquisa da tabela para buscar pelo caminho da tela, pelo tipo ou pelo código do erro.
3. Clique em **Visualizar** na linha do registro. Confira a mensagem e o horário em **Recorded**. A tela de detalhes também mostra a página registrada e as informações que o suporte usa para localizar a origem.
4. Encaminhe ao suporte o horário, a tela, o código ou o tipo do erro e o que você tentou fazer. Use o canal interno da equipe.

A lista de exceções é de consulta. O painel restringe a exclusão dos registros. Entradas novas preservam as informações necessárias para localizar a falha e omitem dados enviados em formulários, cookies e parâmetros.

## Acompanhar o sistema {#acompanhar-o-sistema}

O grupo **Tecnologia e Monitoramento** reúne as ferramentas de acompanhamento para o suporte autorizado.

| Ferramenta | Quando consultar |
| --- | --- |
| **Pulse** | Para verificar se várias telas estão lentas ou se houve um aumento de falhas no período do problema. |
| **Horizon** | Para conferir se tarefas em segundo plano, como preparar uma exportação, estão pendentes, concluídas ou com falha. |
| **Logs da aplicação** | Para consultar mensagens registradas pela aplicação perto do horário de um incidente. O acesso é para leitura. |

**Exemplo.** Se uma exportação ficar em processamento, confirme quando ela foi solicitada. O suporte pode consultar **Horizon** para acompanhar a tarefa e verificar **Exceções** ou **Logs da aplicação** se houver falha. Para localizar o arquivo quando estiver pronto, siga [Relatórios e exportações](./relatorios.md#exportar-um-relatorio-da-central).

Para consultar alterações feitas em cadastros do painel, abra [Auditoria](./auditoria.md).
