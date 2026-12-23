# Acampamento de Famílias

Aplicação Laravel 13 e Filament 5 para PHP 8.6. O sobrenome identifica a inscrição. Os integrantes, seus tamanhos de camiseta e informações de saúde ficam no campo existente `form_data.familiares`. As vagas e o preço são calculados por integrante.

O site local é [familias.test](https://familias.test), com a administração em [/admin](https://familias.test/admin). A instalação do Lerd usa MySQL, Redis e Mailpit. O worker de fila gera relatórios privados e notificações. O agendador concilia os repasses de cartão configurados como automáticos.

## Preparação

Com o site vinculado ao Lerd, instale as dependências e rode as migrações. O Composer precisa de acesso ao repositório privado do Filament para instalar o Blueprint em desenvolvimento.

```sh
lerd composer install
npm ci
npm run build
lerd artisan migrate --seed
lerd artisan storage:link
lerd artisan boost:update --no-discover
```

Para o primeiro acesso em uma instalação vazia, abra `/admin/login` e cadastre o primeiro Super Administrador. O formulário define as credenciais da conta e fica indisponível após a conclusão. Crie as próximas contas em **Usuários**, dentro do painel. O comando `php artisan familia:administrador email-do-organizador` concede o perfil a uma conta existente quando necessário.

Durante o deploy em produção, execute:

```sh
php artisan migrate --force
php artisan db:seed --class=PermissionSeeder --force
```

A migração provisiona os perfis Super Administrador, Administrador, Financeiro, Enfermaria e Usuário Comum. O seeder garante que os perfis padrão estejam presentes a cada deploy e preserva as permissões configuradas nos perfis existentes.

## Importar respostas da equipe de trabalho de 2027

No painel, o **Super Administrador** pode clicar em **Importar equipe** em **Inscrições - Equipe de Trabalho** ou, se a equipe estiver desabilitada, em **Configurações Gerais**. Selecione o XLSX original de até 5 MB, confira a prévia e clique em **Confirmar importação**.

Para importar pelo terminal, coloque o XLSX original do formulário em um diretório privado do servidor, fora de `public` e do Git. No exemplo, o arquivo foi renomeado para `equipe-2027.xlsx`. Execute na raiz do projeto com o mesmo usuário da aplicação.

```sh
php artisan equipe:importar storage/app/equipe-2027.xlsx --simular
php artisan equipe:importar storage/app/equipe-2027.xlsx
```

A simulação lê a primeira aba, valida os cabeçalhos e indica as linhas que precisam de conferência. Mantenha as colunas originais de A a L. A carga habilita a equipe no painel, encerra as inscrições públicas da equipe e grava as famílias como pendentes, sem definir grupos, gerar cobranças ou enviar notificações. As fotos permanecem como links do Drive.

O comando identifica a resposta pelo carimbo de envio e pelo e-mail, usando o telefone ou o sobrenome quando necessário. Outra execução preserva correções feitas no painel e avisa quando a carga já foi feita. Se um e-mail ou telefone principal já estiver associado a outra resposta, a carga é interrompida sem gravar o lote. Confira as linhas indicadas antes de repetir. Remova a cópia do servidor depois de conferir os dados.

## Tecnologia e monitoramento

Para liberar o grupo **Tecnologia e Monitoramento**, inclua os IDs das contas autorizadas em `MONITORING_ACCESS_USER_IDS` no `.env` do ambiente. Separe os IDs por vírgulas, por exemplo `MONITORING_ACCESS_USER_IDS=12,34`. O ID é o número na URL de edição da conta em **Usuários**. Cada conta precisa ter acesso ao painel. Com a lista vazia, o grupo fica oculto e as URLs ficam protegidas para todos os usuários, inclusive Super Administradores. Se o ambiente usa cache de configuração, recarregue-o com `php artisan config:cache`.

- **Pulse** acompanha requisições, consultas e jobs lentos, filas, cache e uso de CPU, memória e disco.
- **Horizon** supervisiona os jobs enviados à fila Redis. O agendador registra as métricas a cada cinco minutos.
- **Exceções** mostra os erros reportados pelo Laravel com arquivo, linha e pilha de execução.
- **Logs da aplicação** permite consultar os arquivos em `storage/logs`. Em produção, inclua `single` ou `daily` em `LOG_STACK` quando usar o canal `stack`.

O Lerd executa `horizon`, `pulse:check` e o agendador. Nos demais ambientes, configure `QUEUE_CONNECTION=redis` e supervisione os processos `php artisan horizon`, `php artisan pulse:check` e `php artisan schedule:work` (ou agende `schedule:run` a cada minuto). Use o Horizon como consumidor da fila Redis padrão.

## Inscrições

Em **Configurações Gerais**, a organização define o limite total de participantes, os valores por pessoa, a liberação das inscrições e os links restritos. Quando faltam vagas para a família inteira, a inscrição entra na lista de espera. A equipe pode gerar um convite de 48 horas para a família confirmar. A confirmação verifica as vagas novamente e gera a cobrança em uma única transação.

O vínculo entre inscrição e lançamento financeiro é gravado para as novas cobranças. Lançamentos históricos sem identificador de inscrição continuam disponíveis no financeiro. Nenhuma associação é inferida pelo sobrenome.

`lerd pest` roda os testes com SQLite em memória.

## Manual do painel

O manual do LaRecipe abre em `/admin/ajuda` após o login no painel. O ícone de interrogação do painel abre o guia da tela em um painel lateral. Os artigos e as capturas com dados fictícios ficam em `docs/`, e o mapa de atalhos em `app/Support/Manual/PanelManual.php`.

Ao mudar um fluxo do painel, revise os passos, as imagens e as âncoras dos guias relacionados. Rode `lerd artisan larecipe:validate` para verificar o conteúdo e a navegação.

O MCP local está configurado para Codex em `.codex/config.toml` e inicia com `php artisan larecipe:mcp`. Na máquina de desenvolvimento, `lerd artisan boost:update --no-discover` instala as quatro skills do LaRecipe no diretório de skills do agente.

A referência pública para assistentes usa o conteúdo de `docs-ai/`. A página `/ajuda-ia` oferece atalhos para ferramentas de IA, `/ajuda-ia/ask` busca trechos e `/ajuda-ia/mcp` atende clientes MCP de leitura. Ao atualizar uma orientação pública, revise o guia correspondente e rode `lerd artisan larecipe:validate --set=consultas`.
