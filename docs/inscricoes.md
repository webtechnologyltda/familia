---
title: Inscrições de famílias
description: Cadastre famílias, consulte fichas e organize a espera, as tribos e o check-in.
sources: ["app/Filament/Resources/CampistaResource.php", "app/Filament/Resources/CampistaResource/**", "app/Filament/Actions/ReplaceFamilyPhoto.php", "app/Support/FamilyRegistration.php"]
---

# Inscrições de famílias

Abra **Gestão Acampamento → Famílias** para consultar as inscrições. As ações disponíveis dependem do seu perfil.

Para conferir famílias que responderam ao formulário de voluntários, acesse [Equipe de trabalho e grupos](equipe.md).

## Localizar uma inscrição {#localizar-uma-inscricao}

1. Na lista de **Famílias**, digite parte do sobrenome ou o número da coluna **Cód.** em **Pesquisar**.
2. Use as abas **Todas**, **Lista de espera**, **Pendente**, **Pago** e **Cancelado** para limitar a lista por situação. O número ao lado da aba mostra a contagem de inscrições daquela situação.
3. Para combinar a pesquisa com **Status**, **Tribo** ou **Presença**, abra o ícone de filtros. Limpe os filtros ou volte à aba **Todas** se não encontrar o registro.
4. Clique em uma área da linha, como o **Sobrenome da família**, para abrir a ficha. Clicar em um telefone abre o WhatsApp. Use a coluna **Tribo** para mudar a tribo quando tiver permissão.
5. Use **Agrupar por** se precisar revisar as famílias de uma mesma tribo, situação ou presença em blocos separados.

![Lista de famílias simuladas com abas de situações e busca por sobrenome ou código](./_assets/inscricoes-lista.webp)

| Situação na lista | O que indica |
| --- | --- |
| Pendente | A família tem vaga e a inscrição ainda aguarda a quitação. |
| Pago | A situação da inscrição está marcada como paga. A confirmação de presença é uma etapa à parte. |
| Lista de espera | A inscrição está esperando vaga para todos os integrantes. |
| Cancelado | A família foi retirada da lista de participantes ativos. |

## Cadastrar uma família {#cadastrar-uma-familia}

1. Na lista, pesquise pelo sobrenome para verificar se a família já foi inscrita.
2. Clique em **Criar inscrição**. Em **Inscrição**, use **Pendente** para registrar a família com vaga ou **Lista de espera** se ela precisa aguardar. Indique uma tribo e uma observação se já tiver essas informações.
3. Em **Família**, preencha o **Sobrenome da família**, anexe a **Foto da família** e informe o **Telefone de contato** com DDD. Preencha **Segundo telefone** se houver uma pessoa alternativa para contato.
4. Se souber, informe a paróquia e a comunidade. A comunidade pode aparecer como opção de lista ou como um campo para digitar.
5. Em **Integrantes da família**, informe o nome, a data de nascimento, o vínculo com o responsável e o tamanho da camiseta. Identifique o responsável uma única vez.
6. Responda às perguntas sobre medicamentos, cuidados especiais e participação anterior em retiros. Se marcar **Sim**, preencha os detalhes solicitados na tela. Use **Adicionar familiar** para repetir a etapa para cada pessoa.
7. Em **Endereço**, informe o CEP e confira os campos sugeridos. Preencha o número da residência. Se a busca não encontrar o CEP, confira o código e complete os campos manualmente.
8. Clique em **Criar**. Confira o código da ficha e, na lista, revise a situação. Se não houver vagas para todos, a nova inscrição entra na **Lista de espera**.

![Formulário de nova inscrição com os dados da inscrição e da família](./_assets/inscricoes-criar.webp)

**Exemplo de preenchimento.** Para a família fictícia **Oliveira**, cadastre Marina como responsável, indique Theo como filho, informe o tamanho da camiseta de cada um e confirme que os dois aparecem antes de salvar.

## Abrir a ficha da família {#abrir-a-ficha-da-familia}

1. Clique no sobrenome na lista de **Famílias**.
2. Confira no topo o nome, o código, a data da inscrição e a quantidade de integrantes. O cabeçalho pode mostrar **Inscrita** para uma família com vaga. Confira a situação específica na lista se precisar distinguir **Pendente** de **Pago**.
3. Em **Integrantes da família**, confira idade, vínculo, camiseta e participação anterior. Informações de saúde e valores aparecem conforme o perfil.
4. Em **Contato e endereço**, clique em um telefone para abrir uma conversa no WhatsApp. Se houver mapa, ele indica a localização aproximada pelo CEP. Use o endereço escrito para verificar rua e número.
5. No quadro **Inscrição**, confira a bandeira da tribo ou a indicação **Sem tribo definida** e a situação de presença.
6. Quando a seção de lançamentos estiver disponível, consulte os registros vinculados à família. O valor por integrante da ficha segue a faixa de idade das configurações atuais. Confira os recebimentos efetivos no lançamento.

![Ficha simulada com o cabeçalho da família, os integrantes e as informações de contato e inscrição](./_assets/inscricoes-ficha.webp)

## Editar uma inscrição {#editar-uma-inscricao}

1. Abra a ficha e clique em **Editar inscrição**. Também é possível clicar em **Editar** na lista.
2. Na parte de cima, confira o código da família. Atualize **Dados da família**, **Participação da família** ou **Contato e endereço** conforme o pedido.
3. Para corrigir dados de alguém, abra o cartão do integrante. Se for adicionar uma pessoa, clique em **Adicionar familiar** e informe os dados dela. Confira a disponibilidade antes de alterar a composição de uma família. Se não houver vagas para todos os integrantes, a alteração não será salva.
4. Revise as **Observações** e a **Tribo** na seção **Inscrição**. A opção **Presença confirmada** aparece quando a inscrição está paga.
5. Clique em **Salvar alterações** e depois em **Ver ficha** para conferir o que foi ajustado.

### Ampliar, adicionar ou substituir a foto

1. Na ficha, clique na miniatura da foto para abrir a versão ampliada.
2. Para voltar à ficha, clique no **X** no alto da tela, na área escura ao redor da foto ou pressione **Esc**.
3. Se precisar trocar a foto e tiver permissão para editar, clique no botão com ícone de câmera. O texto indica **Adicionar foto da família** ou **Substituir foto da família**.
4. Selecione uma imagem JPG, JPEG, PNG ou WebP de até 4 MB. Clique em **Salvar foto** e confira a nova miniatura. Para uma foto em HEIC, exporte uma cópia em JPG ou PNG antes.

## Convidar uma família da lista de espera {#convidar-uma-familia-da-lista-de-espera}

1. Na lista de **Famílias**, abra a aba **Lista de espera** e encontre a inscrição.
2. Confira na ficha quantos integrantes precisam de vaga. O convite deve contemplar a família inteira.
3. De volta à lista, clique em **Convite da lista de espera**. Copie o link apresentado e envie diretamente ao contato da família. O link vale por dois dias.
4. Oriente o responsável a abrir o link e clicar em **Confirmar inscrição da família**. A confirmação depende de ainda haver vagas suficientes.
5. Após a confirmação, confira se a família passou para **Pendente**. A família pode então seguir as instruções de pagamento.

## Confirmar a presença {#confirmar-a-presenca}

1. Em **Famílias**, use a aba **Pago** e busque a família pelo sobrenome ou código.
2. Confira com a família se o registro aberto corresponde a quem chegou.
3. Na linha, clique no ícone de polegar com a dica **Confirmar Presença no Acampamento** e confirme.
4. Confira a coluna **Presença** ou abra a ficha para ver **Confirmada**.
5. Se o check-in foi feito por engano, use **Remover a presença no Acampamento** na mesma linha e confirme a correção.

## Cancelar ou excluir uma inscrição {#cancelar-ou-excluir-uma-inscricao}

1. Para cancelar, localize a família na lista e clique em **Cancelar Inscrição**, no ícone vermelho.
2. Preencha **Observação** com o motivo para que a equipe saiba por que a inscrição foi cancelada.
3. Confira o nome antes de confirmar. A presença também é removida. Consulte a aba **Cancelado** para localizar a ficha depois.
4. Se houve pagamento e é necessário devolver dinheiro, encaminhe o caso à equipe financeira com o código da inscrição e o valor a devolver. O cancelamento da lista não registra a devolução.

O botão **Excluir inscrição** é uma ação definitiva do perfil **Super Administrador**. Abra a ficha, confira com atenção o código e leia a caixa de confirmação. A exclusão remove a inscrição e os lançamentos vinculados. A tribo permanece cadastrada.

Para separar famílias por tribo, consulte [Tribos](tribos.md). Para baixar fichas, veja [Relatórios e exportações](relatorios.md). O guia [Pagamentos de inscrições](financeiro-pagamentos.md) mostra como registrar recebimentos e conferir os valores já pagos.
