---
title: 'Lançamentos financeiros'
description: 'Como cadastrar receitas, despesas e doações, incluir itens, registrar lotes e consultar comprovantes.'
sources: ["app/Actions/DeleteLancamento.php", "app/Policies/LancamentoPolicy.php", "app/Filament/Resources/LancamentoResource.php", "app/Filament/Resources/LancamentoResource/Forms/LancamentoForm.php", "app/Filament/Resources/LancamentoResource/LinkedRegistrations.php", "app/Filament/Resources/LancamentoResource/Pages/BatchLancamentos.php", "app/Filament/Resources/LancamentoResource/Pages/EditLancamento.php", "app/Filament/Resources/LancamentoResource/Widgets/StatsFinanceiro.php", "resources/views/filament/resources/lancamento-resource/partials/registration-option.blade.php", "resources/views/filament/resources/lancamento-resource/widgets/stats-financeiro.blade.php"]
---

# Lançamentos financeiros

Use **Financeiro → Lançamentos** para registrar e consultar receitas, despesas e doações. Um lançamento reúne os itens de uma mesma compra, recebimento ou outra movimentação. O lote cadastra várias movimentações independentes de uma só vez.

## Localizar um lançamento {#localizar-um-lancamento}

1. Abra **Financeiro → Lançamentos**.
2. Em **Pesquisar**, digite o código ou parte da descrição. Use o código se houver registros com nomes parecidos.
3. Clique em **Filtros** para selecionar **Status**, **Tipo**, **Pagamento**, **Categoria** ou um intervalo entre **Data inicial** e **Data final**.
4. Em **Exibição**, deixe **Lançamentos principais** para ver cada movimentação completa. Se quiser consultar registros individuais gerados por pagamentos parciais, selecione **Pagamentos vinculados**.
5. Se estiver buscando operações de famílias ou da equipe, marque **Vinculados a inscrições**. Para vendas antigas que precisam de confirmação dos dados do cartão, marque **Cartão aguardando revisão**.
6. Na linha encontrada, confira **Valor total**, **Já pago** e **Saldo em aberto**. Clique no ícone de olho para abrir os detalhes. Passe o ponteiro sobre o ícone na coluna **Status** para ver o nome da situação.

O controle de colunas permite exibir **Forma de pagamento**, **Comprador** e **Lote do pagamento**. Em **Agrupar por**, é possível organizar a tabela por situação contábil, tipo ou lote.

Os cartões no alto da tela resumem o caixa completo. **Despesas** mostra as saídas pagas em vermelho e **Doações** mostra as entradas classificadas como doação em azul. Em **Total em caixa**, o saldo fica verde quando é positivo e vermelho quando é negativo. Para conferir os totais por período, use os filtros do [Dashboard financeiro](financeiro.md#usar-os-filtros).

![Lista de lançamentos de demonstração com os totais do caixa e os valores pagos e em aberto de cada lançamento](./_assets/financeiro-lancamentos.webp)

## Cadastrar um lançamento {#cadastrar-um-lancamento}

1. Em **Financeiro → Lançamentos**, clique no botão **+**, no alto da tela. O nome da ação é **Criar lançamento**.
2. Em **Descrição do lançamento**, escreva algo fácil de localizar. Por exemplo, “Materiais para a oficina das famílias”.
3. Em **Tipo de Lançamento**, selecione **Receita**, **Despesa** ou **Doação**. Para despesa, preencha **Comprador** se precisar identificar quem fez a compra.
4. Confira a **Data de Lançamento**. Ao cadastrar um valor já pago, informe a data da movimentação.
5. Se estiver registrando um valor ainda em aberto, escolha **Pendente** e **Não Pago**. Se a movimentação já estiver totalmente paga, escolha **Pago** e informe **Pix**, **Dinheiro** ou **Cartão**. Se for cartão, informe também **Parcelas no cartão**.
6. Na seção **Itens do lançamento**, preencha o primeiro **Item**, selecione a **Categoria** correspondente e confira o **Valor do item**. Se a categoria oferecer um valor sugerido, confirme o valor real antes de salvar.
7. Clique em **Adicionar item** para inserir as demais linhas. Compare **Total dos itens** com a nota, o recibo ou o comprovante.
8. Preencha **Observação** e anexe os comprovantes necessários. Aguarde o fim do envio dos arquivos.
9. Clique em **Criar**. Confira o registro na lista pelo nome ou código.

Na simulação abaixo, a compra de materiais da oficina tem kits de papelaria por R$ 120,00 e etiquetas por R$ 80,00. Ambos usam a categoria **Materiais**. O total é R$ 200,00 e a despesa foi registrada como **Pendente** e **Não Pago**.

Ao abrir um lançamento antigo sem itens, a tela pode mostrar **Valor total** e **Categoria** no próprio lançamento. Nos lançamentos com itens, o painel soma as linhas e mostra as categorias de cada uma.

![Formulário de criação de uma despesa de R$ 200,00 com dois itens da categoria Materiais](./_assets/financeiro-criar.webp)

### Vincular um item a uma inscrição {#vincular-um-item-a-uma-inscricao}

1. Em um lançamento do tipo **Receita**, selecione a categoria **Inscrição** no item.
2. Abra **Inscrição vinculada** e digite o sobrenome ou código da família.
3. Confira a foto da família, o código e o sobrenome antes de selecionar. O painel mostra uma imagem padrão para as famílias sem foto cadastrada.
4. Compare o valor sugerido com o valor esperado. O painel usa as tarifas por idade dos integrantes para sugerir o valor quando o campo está disponível para preenchimento automático.
5. Salve e abra o detalhe. Com acesso à ficha da família, o vínculo aparece em **Inscrição vinculada** e em **Lançamentos vinculados** na ficha.

Se tiver acesso à ficha da família, o botão **Criar lançamento** abre o cadastro com a inscrição e o tipo Receita preenchidos. Use esse atalho para criar uma movimentação que precisa fazer referência à família. Para dar baixa numa cobrança já existente, consulte [Receber por inscrição](financeiro-pagamentos.md#receber-por-inscricao).

Na categoria **Contribuição Equipe de Trabalho**, escolha **Equipe interna** ou **Equipe externa** em **Tarifa por integrante** para preencher o valor configurado.

## Registrar lançamentos em lote {#registrar-lancamentos-em-lote}

1. Em **Financeiro → Lançamentos**, clique no botão com o ícone de retângulos empilhados. O nome da ação é **Registrar lançamentos em lote**.
2. Preencha o primeiro lançamento com descrição, tipo, data, status, forma de pagamento e itens.
3. Clique em **Adicionar lançamento** para inserir outra movimentação. Se as duas forem parecidas, use **Duplicar lançamento** e atualize a descrição, os valores e os campos que mudam.
4. Confira cada lançamento. Os totais são calculados para cada movimentação.
5. Clique em **Registrar lote**. Após a mensagem **Lote registrado**, confira os registros na tabela.
6. Para reunir os registros desse envio, use **Agrupar por → Lote**. Nos detalhes, o campo **Lote** mostra o código que identifica aquele conjunto.

Exemplo simulado. A equipe comprou material de papelaria numa loja e pagou um serviço de transporte a outro fornecedor. Registre duas despesas no lote, cada uma com seus itens e comprovantes.

![Formulário de lançamentos em lote com operações de demonstração](./_assets/financeiro-lote.webp)

## Consultar os detalhes {#consultar-os-detalhes}

1. Encontre o registro na tabela e clique na linha ou no ícone de visualizar.
2. Em **Detalhes do lançamento**, confirme o número, a data, o status e os três valores do resumo.
3. Em **Dados do lançamento**, confira tipo, forma de pagamento, categorias e observação. Despesas podem mostrar o **Comprador**.
4. Em **Itens do lançamento**, revise o valor de cada item.
5. Se houver **Histórico de pagamentos**, veja as datas, formas e valores. Clique no número de um pagamento para abrir seu registro.
6. Confira os cartões **Inscrição vinculada**, **Comprovantes** e a lista **Repasses do cartão**, quando disponíveis para seu perfil.

Nos registros de pagamentos parciais, use **Lançamento de origem** para voltar ao valor completo. Um estorno com vínculo mostra o campo **Estorno do lançamento**.

## Editar um lançamento {#editar-um-lancamento}

1. Clique no ícone de lápis, disponível na lista e nos detalhes do lançamento. O nome da ação é **Editar**.
2. Confira se o número e a descrição são os do lançamento que você quer alterar. No início do formulário, veja **Situação registrada**, **Já pago** e **Saldo em aberto**. Os valores mostram o que está salvo e são atualizados ao salvar alterações.
3. Se o lançamento estiver associado a uma inscrição que seu perfil pode consultar, confira o nome, o código e a situação no cartão **Inscrição vinculada**. Para famílias da equipe sem foto, o cartão mostra a ilustração da equipe. Quando os itens estiverem ligados a inscrições diferentes, confira os cartões de cada uma.
4. Use **Ver ficha da inscrição** para abrir a ficha em uma nova aba. A edição fica aberta com o que você já preencheu.
5. Atualize os campos disponíveis e clique em **Salvar alterações**. Volte aos detalhes para verificar o resultado.

![Edição de um lançamento parcialmente pago com o valor já pago, o saldo em aberto e a ficha vinculada](./_assets/financeiro-editar-inscricao.webp)

Os perfis **Financeiro** e **Super Administrador** podem corrigir a data, o valor total e o detalhamento de uma cobrança de inscrição sem pagamentos registrados, inclusive se ela estiver cancelada. Para detalhar a cobrança, clique em **Adicionar item**, informe o valor e a categoria de cada linha e confira se **Total dos itens** corresponde ao **Valor total** antes de salvar. Se o lançamento tiver itens, a categoria é informada em cada item.

Uma cobrança cancelada continua com saldo em aberto de R$ 0,00 após a correção. A situação da cobrança acompanha a ficha da inscrição e os recebimentos são registrados em **Receber por inscrição**. [Ver como receber por inscrição](financeiro-pagamentos.md#receber-por-inscricao)

Lançamentos com pagamentos vinculados podem restringir a alteração dos valores, dos itens e das condições de pagamento. Descrição, observação e comprovantes continuam disponíveis conforme a permissão. Quando existe um repasse já recebido, confira a conciliação antes de corrigir os dados financeiros da venda.

A opção **Excluir**, quando aparece, remove o registro definitivamente. Leia a confirmação para verificar se há itens, pagamentos, estornos ou repasses vinculados que também serão removidos. Se uma movimentação ainda em aberto foi cancelada e seus campos estão liberados, você pode manter o registro no histórico usando o status **Cancelado**.

### Confirmar o pagamento integral de um lançamento comum {#confirmar-o-pagamento-integral-de-um-lancamento-comum}

1. Se você já cadastrou uma receita, uma despesa ou uma doação como **Pendente** e todo o valor foi pago, localize o registro existente e abra **Editar**.
2. Com os campos liberados, selecione **Pago** em **Status**, confira a data da movimentação e informe como ela foi paga. Para cartão, preencha a quantidade de parcelas.
3. Anexe o comprovante, se houver, e clique em **Salvar alterações**.
4. Confira se **Já pago** corresponde ao total e se **Saldo em aberto** está em R$ 0,00.

Para cobranças de inscrições, use [Receber por inscrição](financeiro-pagamentos.md#receber-por-inscricao).

## Excluir em lote {#excluir-em-lote}

Somente os perfis **Financeiro** e **Super Administrador** podem excluir em lote. A exclusão é definitiva e também remove itens, repasses, pagamentos e estornos vinculados, mesmo que você não os selecione.

1. Em **Financeiro → Lançamentos**, marque as linhas que deseja excluir.
2. Confira os códigos e valores e clique em **Excluir em lote**.
3. Leia o aviso e clique em **Excluir definitivamente**.

O perfil **Financeiro** só pode excluir lançamentos sem vínculo com inscrições, pagamentos parciais ou estornos. Se a seleção incluir um registro protegido, o painel mantém o lote inteiro. Desmarque os registros protegidos e tente novamente.

Se o **Super Administrador** excluir um pagamento parcial de uma cobrança em aberto, o valor volta ao saldo devedor da cobrança.

## Anexar um comprovante {#anexar-um-comprovante}

1. Abra o cadastro ou edição de um lançamento.
2. Em **Comprovantes → Documento**, selecione uma imagem ou PDF. Cada arquivo pode ter até 2 MB.
3. Selecione os outros comprovantes que pertencem à mesma operação. Aguarde o envio de todos.
4. Crie o lançamento ou salve as alterações.
5. Nos detalhes, clique em **Comprovante 1** ou no número correspondente para visualizar o arquivo. Use o ícone de download, ou **Baixar** na prévia, para guardar uma cópia.
6. Clique no **X** da prévia para voltar ao detalhe.

Veja também [Categorias de lançamento](financeiro-categorias.md) e [Exportações financeiras](financeiro-relatorios.md).
