---
title: Auditoria
description: Consulte quando uma ação aconteceu, quem a registrou e quais campos mudaram.
sources: ["app/Filament/Resources/Audits/**", "app/Policies/AuditPolicy.php"]
---

# Auditoria

Em **Administrativo → Auditoria**, consulte o histórico de alterações registradas no painel. A área é disponível a perfis com permissão de auditoria.

## Encontrar uma alteração {#encontrar-uma-alteracao}

1. Abra **Auditoria** e anote a área ou o número do registro que você quer identificar.
2. Use **Pesquisar** para procurar o código do evento, a referência do registro ou o usuário.
3. Se a lista estiver longa, selecione **Área**, **Evento** e **Usuário da ação**. Use **Registrado desde** e **Registrado até** para limitar o período.
4. Se precisar, filtre por **Origem da ação**, **Tipo de dispositivo** ou **Endereço IP**.
5. Aplique os filtros, confira a data de **Registrado em** e abra **Detalhes** na linha do evento.

![Histórico de auditoria do ambiente de demonstração, com filtros e registros de alterações](./_assets/acesso-auditoria.webp)

**Exemplo de consulta.** Para localizar uma alteração em uma inscrição, escolha a área de famílias, informe a data em que a correção foi solicitada e confira o nome e o código exibidos na lista.

## Ler os detalhes da auditoria {#ler-os-detalhes-da-auditoria}

1. Em **Resumo da ação**, confira o evento, a data, a área e o registro afetado.
2. Em **Identidade e origem**, confira qual conta fez a ação e se houve acesso em nome de outra pessoa.
3. Em **Alterações registradas**, compare os dados anteriores e os novos. Para corrigir o cadastro, anote o campo, abra a tela correspondente e revise o valor antes de salvar.
4. Expanda **Contexto técnico** se precisar identificar o dispositivo, o endereço IP ou a página da ação.

![Detalhes da auditoria de uma entrada no painel realizada por uma conta de demonstração](./_assets/auditoria-evento.webp)

O perfil **Super Administrador** pode excluir um registro do histórico pelo botão **Excluir** na tela de detalhes. A exclusão remove o evento da auditoria. A alteração que gerou o evento permanece no cadastro de origem.
