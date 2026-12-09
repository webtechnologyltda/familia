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

## Inscrições

Em **Configurações Gerais**, a organização define o limite total de participantes, os valores por pessoa, a liberação das inscrições e os links restritos. Quando faltam vagas para a família inteira, a inscrição entra na lista de espera. A equipe pode gerar um convite de 48 horas para a família confirmar. A confirmação verifica as vagas novamente e gera a cobrança em uma única transação.

O vínculo entre inscrição e lançamento financeiro é gravado para as novas cobranças. Lançamentos históricos sem identificador de inscrição continuam disponíveis no financeiro. Nenhuma associação é inferida pelo sobrenome.

`lerd pest` roda os testes com SQLite em memória.
