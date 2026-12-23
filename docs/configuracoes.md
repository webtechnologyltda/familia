---
title: Configurações gerais
description: Ajuste vagas, disponibilidade das inscrições, valores, dados de pagamento e repasses.
sources: ["app/Filament/Pages/GeneralSettingsPage.php", "app/Settings/GeneralSettings.php", "app/Support/RegistrationAccessGuard.php", "app/Support/Financeiro/RegistrationPricing.php"]
---

# Configurações gerais

Abra **Configurações → Configurações Gerais**. Esta tela altera o que as pessoas veem no site e as regras usadas pelo painel. Registre a decisão acordada com a coordenação antes de editar valores ou limites. Depois de cada alteração, clique em **Salvar configurações**.

![Configurações gerais de demonstração com as seções de atendimento e acesso às inscrições](./_assets/configuracoes-gerais.webp)

## Abrir, pausar ou encerrar as inscrições {#abrir-pausar-ou-encerrar-as-inscricoes}

1. Localize **Controle de Vagas**.
2. Informe o **Limite de participantes** conforme a capacidade do evento. O sistema conta pessoas da família, inclusive das inscrições pendentes. Famílias canceladas ou na espera não ocupam essas vagas.
3. Em **Status das inscrições dos campistas**, escolha **Liberado** para receber inscrições, **Trancado** para fazer uma pausa ou **Encerrado** para fechar o formulário.
4. Com a equipe de trabalho habilitada, escolha separadamente o **Status das inscrições da equipe de trabalho**.
5. Clique em **Salvar configurações** e abra a página pública para conferir a mensagem ou o formulário que aparece.

**Exemplo.** Se restam duas vagas e uma família de três pessoas se inscreve pelo site, a família inteira entra na **Lista de espera**. Consulte [Inscrições de famílias](inscricoes.md#convidar-uma-familia-da-lista-de-espera) para convidá-la quando houver espaço para todos.

## Definir quem pode abrir o formulário do site {#definir-quem-pode-abrir-o-formulario-do-site}

1. Em **Acesso às inscrições**, ative **Habilitar equipe de trabalho** se a coordenação vai usar o formulário e a gestão de grupos da equipe.
2. Em **Página inicial**, escolha qual inscrição deve aparecer quando alguém abre o endereço principal do site. A escolha é exibida quando a equipe de trabalho está habilitada.
3. Ative **Exigir link de acesso para famílias** ou **Exigir link de acesso para equipe** para restringir o formulário ao público que receber o link.
4. Salve. Copie o endereço indicado em **Link de acesso para famílias** ou **Link de acesso para equipe** e envie ao público correspondente.

Com a equipe desativada, o **Super Administrador** pode usar **Importar equipe** no topo da página. Ao incluir novas famílias, a importação habilita a gestão da equipe e mantém o formulário público da equipe fechado. [Veja como importar a planilha](equipe.md#importar-a-planilha-da-equipe).
5. Teste o endereço em uma aba privada do navegador. Quem já está com a sessão do painel aberta pode ver o formulário mesmo com o acesso por link ativado.

O link geral de acesso abre o formulário para uma nova inscrição. Para convidar uma família que já está na fila, use **Convite da lista de espera** na inscrição correspondente.

## Atualizar atendimento, Pix e dados da conta {#atualizar-atendimento-pix-e-dados-da-conta}

1. Em **Pagamento e atendimento no site**, preencha **WhatsApp do atendente** com DDD e telefone. Esse número recebe dúvidas e comprovantes das inscrições.
2. Se estiver autorizado a editar pagamentos, revise **Dados da conta**. Informe favorecido, instituição e dados para transferência.
3. Cole o código completo em **Pix copia e cola**. O site gera o QR Code a partir desse mesmo código.
4. Clique em **Salvar configurações**. Abra a área de pagamento do site, confira o número e os dados exibidos, teste **Copiar código Pix** e abra o QR Code. Ao escanear para conferir, revise o nome do favorecido antes de confirmar qualquer operação.

## Alterar tarifas por integrante {#alterar-tarifas-por-integrante}

1. Em **Valores por integrante**, preencha a **Idade máxima para a tarifa infantil**.
2. Informe o valor no campo **Até … anos** e o valor no campo **A partir de … anos**. Os textos mudam para acompanhar a idade escolhida.
3. Com a equipe habilitada, informe também os valores de **Equipe interna** e **Equipe externa**.
4. Salve a tela. Confira os valores no site e, com o perfil adequado, o valor individual na ficha de inscrição.
5. Para conferir uma inscrição que já tem cobrança, abra também o lançamento vinculado. Use o total do lançamento e os pagamentos registrados para acompanhar o saldo.

**Exemplo.** Com o limite infantil em **10**, uma pessoa de 10 anos segue a tarifa infantil. A tarifa seguinte se aplica a partir de 11 anos.

## Ajustar recebimentos de cartão {#ajustar-recebimentos-de-cartao}

1. Com permissão financeira, localize **Recebimentos de cartão**. Confira as condições de repasse da operadora usada no evento.
2. Defina o **Máximo de parcelas** aceito nas operações da equipe.
3. Escolha a **Regra de repasse** e a **Contagem de dias** conforme as condições da operadora.
4. Preencha **Dias até o primeiro repasse** e **Dias entre repasses** conforme a regra adotada. Em **Conciliação**, selecione como a equipe confirma os recebimentos.
5. Salve as configurações. Ao registrar a próxima operação de cartão, confira as previsões na área **Recebimentos de cartão**.

Os campos de valores, conta, Pix e cartão exigem acesso às configurações e permissão para gerenciar pagamentos. Se um campo aparecer bloqueado, encaminhe a alteração para a pessoa responsável.
