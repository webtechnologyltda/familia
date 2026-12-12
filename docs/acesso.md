---
title: Usuários e perfis de acesso
description: Crie contas de trabalho e controle quais áreas e ações cada perfil pode usar.
sources: ["app/Filament/Auth/**", "app/Filament/Resources/UserResource*", "app/Filament/Resources/UserResource/**", "app/Filament/Resources/Roles/**", "app/Models/User.php", "app/Support/Permissions/PermissionCatalog.php", "lang/vendor/filament-impersonate/pt_BR/banner.php"]
---

# Usuários e perfis de acesso

Use **Administrativo → Usuários** para gerenciar as contas e **Administrativo → Perfis de acesso** para revisar o que cada grupo pode fazer. Uma conta precisa de pelo menos um perfil vinculado para entrar no painel.

## Configurar o primeiro administrador {#configurar-o-primeiro-administrador}

Em uma instalação sem usuários, acesse o painel. A tela abre **Cadastre o primeiro administrador**. Informe nome, e-mail, senha e confirmação da senha. Ao concluir, a conta recebe o perfil **Super Administrador**. Depois disso, os demais usuários são criados por dentro do painel.

## Gerenciar usuários {#gerenciar-usuarios}

Na lista **Usuários**, use **Pesquisar** para localizar uma conta pelo nome ou e-mail. Em **Perfis**, confira o acesso atribuído a cada pessoa. Filtre por perfil ou data de criação quando precisar revisar várias contas.

![Lista de usuários de demonstração com e-mail e perfis de acesso](./_assets/acesso-usuarios.webp)

## Cadastrar um usuário {#cadastrar-um-usuario}

1. Abra **Administrativo → Usuários** e pesquise pelo nome ou e-mail. Se a pessoa já está cadastrada, edite a conta existente.
2. Clique em **Criar usuário** acima da lista. Informe o nome, o e-mail, a senha inicial e a confirmação. Verifique o e-mail antes de criar.
3. Clique em **Criar** e abra o cadastro para edição.
4. Em **Grupos de Permissões**, clique em **Vincular**. Em **Selecione um Perfil**, escolha o perfil e clique novamente em **Vincular**.
5. Revise os perfis da conta. Oriente a pessoa a usar o endereço do painel e seu próprio e-mail. Combine uma forma privada de entregar a senha inicial e peça que ela altere a senha em **Meu perfil** no primeiro acesso.

**Exemplo.** Para alguém que trabalha com recebimentos, use o perfil **Financeiro**. A pessoa poderá abrir o financeiro e consultar as fichas de famílias necessárias ao trabalho.

## Editar um usuário {#editar-um-usuario}

1. Em **Usuários**, pesquise pelo nome ou e-mail e clique em **Editar**.
2. Em **Dados da conta**, altere o nome ou o e-mail e clique em **Salvar alterações**. A pessoa usa **Meu perfil** ou a recuperação na tela de entrada para alterar a própria senha.
3. Para mudar o acesso, confira **Grupos de Permissões**. Vincule o perfil correspondente e remova o vínculo que deixou de ser necessário. Uma pessoa pode acumular os acessos dos perfis vinculados.
4. Volte à lista e confira a coluna **Perfis**. Oriente a pessoa a entrar de novo e verificar a área da qual precisa.

Em **Informações da conta**, confira a foto de perfil e as datas de criação e da última atualização.

![Edição de uma conta de demonstração com os dados da conta e o perfil Financeiro vinculado](./_assets/acesso-editar-usuario.webp)

Use **Excluir** na edição quando a conta tiver de ser removida. Confira nome e e-mail na confirmação. Na lista, os filtros **Perfis** e **Criado em** ajudam a localizar a conta correta.

## Conferir o acesso de outro usuário {#conferir-o-acesso-de-outro-usuario}

Use esta opção para conferir quais telas e ações aparecem para a conta de alguém que pediu ajuda. A função está disponível para **Super Administrador** em contas habilitadas com outros perfis.

1. Em **Administrativo → Usuários**, localize a conta pelo nome ou e-mail.
2. Na linha dessa conta, clique em **Acessar como usuário** e confirme.
3. Confira o nome no aviso de simulação. O painel mostra as áreas e ações da conta selecionada.
4. Ao terminar a conferência, clique em **Parar simulação de acesso** para voltar à sua conta.

O início e o fim da simulação ficam registrados na [Auditoria](auditoria.md#ler-os-detalhes-da-auditoria).

## Gerenciar perfis de acesso {#gerenciar-perfis-de-acesso}

Na lista de **Perfis de acesso**, localize o grupo de permissões e confira as colunas **Permissões** e **Usuários**. Antes de atribuir um perfil, confira as ações que ele libera e as contas que já o usam.

![Lista dos perfis de acesso no ambiente de demonstração](./_assets/acesso-perfis.webp)

## Consultar um perfil de acesso {#consultar-um-perfil-de-acesso}

1. Abra **Administrativo → Perfis de acesso** e pesquise pelo nome.
2. Confira **Permissões** e **Usuários** na lista.
3. Abra o perfil pelo nome ou pela ação de visualizar. Na seção **Permissões**, digite o nome de uma área ou ação para encontrá-la.
4. Expanda a área para ver as permissões marcadas.

| Perfil de origem | Para que serve |
| --- | --- |
| **Super Administrador** | Acesso completo, incluindo usuários, perfis, auditoria, configurações e financeiro. |
| **Administrador** | Gestão de famílias, equipe e tribos, com os relatórios operacionais disponíveis ao perfil. |
| **Financeiro** | Lançamentos, categorias, recebimentos de cartão, consulta às fichas de famílias e relatórios financeiros. |
| **Enfermaria** | Consulta às fichas, aos cuidados de saúde e ao relatório de enfermagem. |
| **Usuário Comum** | Perfil inicial sem permissões operacionais predefinidas. |

As ações na tela acompanham as permissões que foram atribuídas à conta. Registrar ou alterar pagamentos exige **Financeiro** ou **Super Administrador**. A exportação de fichas exige **Administrador** ou **Super Administrador**, além da permissão correspondente.

## Cadastrar um perfil de acesso {#cadastrar-um-perfil-de-acesso}

1. Como **Super Administrador**, abra **Perfis de acesso** e clique em **Novo perfil**.
2. Em **Nome do perfil**, use um nome que indique a função. Exemplo **Recepção do acampamento**.
3. Use a pesquisa da seção **Permissões** para localizar uma área. Abra o grupo e marque as ações necessárias individualmente. Se a função precisa de toda a área, use **Marcar área** e revise as marcações.
4. Para montar um perfil de consulta, confira as permissões de **Listar** e **Abrir ficha** da área necessária.
5. Clique em **Criar** e vincule o perfil à conta da pessoa pela área **Usuários**.

## Editar um perfil de acesso {#editar-um-perfil-de-acesso}

1. Em **Perfis de acesso**, localize o perfil e clique em **Editar**.
2. Confira quantas contas usam esse perfil antes de alterar as permissões. A mudança vale para todas elas.
3. Use a pesquisa em **Permissões**, marque ou desmarque as ações e clique em **Salvar alterações**.
4. Para conferir, reabra o perfil e revise as marcações. Peça a alguém com esse perfil que verifique se as telas esperadas estão disponíveis.

Os perfis de origem têm nomes protegidos. O **Super Administrador** tem acesso completo e seu perfil está protegido contra edição. Se for excluir um perfil personalizado, revise as contas vinculadas primeiro e use **Excluir perfil** na edição.
