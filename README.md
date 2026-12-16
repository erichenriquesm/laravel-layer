# Laravel Layer — Base para novos projetos

[![CI de pull requests](https://github.com/erichenriquesm/laravel-layer/actions/workflows/ci.yml/badge.svg?event=pull_request)](https://github.com/erichenriquesm/laravel-layer/actions/workflows/ci.yml)

Base para APIs em Laravel com organização por módulos e aplicação pragmática de Ports & Adapters. O módulo `Auth` demonstra o desenho completo com cadastro, login, renovação e revogação de tokens, perfil autenticado e processamento assíncrono após o cadastro.

A stack usa PHP 8.2, Laravel 12, Passport 13, Spatie Laravel Data, MySQL, Redis, RabbitMQ, nginx, Docker Compose e Pest 3. O Redis serve de cache no ambiente de desenvolvimento, e o RabbitMQ recebe o trabalho assíncrono.

## Arquitetura

O controller atua como adaptador HTTP. O DTO de entrada valida o payload, o controller delega ao contrato do caso de uso e a action retorna o DTO de saída. O provider de cada módulo associa os contratos às implementações e registra rotas, middleware, limites de requisições e listeners.

| Diretório | Responsabilidade |
|---|---|
| `modules/Auth/Http/`, `Routes/` e `DTOs/` | Entrada HTTP, autenticação de rotas, validação e serialização. |
| `modules/Auth/Contracts/` e `Actions/` | Portas de entrada e implementação dos casos de uso. |
| `modules/Auth/Models/`, `Support/`, `Events/` e `Listeners/` | Persistência Eloquent, emissão de tokens e reação assíncrona ao cadastro. |
| `modules/Auth/Providers/` | Composição do módulo e configuração da política de autenticação. |
| `modules/Shared/` e `app/` | Contratos e códigos de erro compartilhados, tratamento de exceções e integração com o framework. |

**Portas de entrada e acoplamento ao Laravel.** O `AuthController` recebe `LoginContract` pelo contêiner. Isso permite trocar a action em um teste HTTP, como demonstra o teste de binding. As actions ainda usam Eloquent, recursos do Laravel e Passport. Essa escolha mantém a implementação próxima do framework e torna os testes de persistência e autenticação dependentes de uma aplicação Laravel inicializada. [Controller](modules/Auth/Http/Controllers/AuthController.php) · [Teste de substituição do contrato](modules/Auth/Tests/Feature/LoginBindingSwapTest.php)

Para criar outro módulo, a estrutura de `modules/Auth` serve de referência. Os providers encontrados em `modules/*/Providers/*ServiceProvider.php` são registrados por convenção. O mapeamento PSR-4 de `Modules\` está configurado no Composer. [Descoberta de módulos](app/Providers/ModuleServiceProvider.php) · [Autoload](composer.json)

## Cadastro e processamento assíncrono

```mermaid
sequenceDiagram
    participant C as AuthController
    participant A as RegisterUser
    participant D as MySQL
    participant Q as RabbitMQ
    participant W as Worker Laravel
    participant R as Cache Redis
    C->>A: handle(RegisterUserDTO)
    A->>D: Persiste usuário com senha em hash
    A->>Q: Enfileira listener via dispatcher de UserRegistered
    A-->>C: UserDTO
    Q-->>W: Entrega o trabalho enfileirado
    alt Primeira tentativa
        W->>Q: release com atraso de 5 segundos
    else Entrega posterior
        W->>R: Registra welcome_sent para o usuário
    end
```

A action anuncia `UserRegistered` pelo dispatcher do Laravel. O provider liga o evento ao listener `SendWelcomeNotification`, que implementa `ShouldQueue`. O listener simula uma falha transitória na primeira tentativa e registra a conclusão no cache numa entrega posterior. A entrega real de uma notificação fica fora desse exemplo. [Action de cadastro](modules/Auth/Actions/RegisterUser.php) · [Provider](modules/Auth/Providers/AuthModuleServiceProvider.php) · [Listener](modules/Auth/Listeners/SendWelcomeNotification.php)

O cadastro grava o usuário e o evento `UserRegistered` na tabela `auth_outbox` na mesma transação. O serviço `scheduler` do Compose executa `schedule:work`, que publica os eventos pendentes pelo dispatcher Laravel e remove cada registro somente após confirmação do broker. Se o broker falhar ou retornar NACK/`basic.return`, o comando falha e o registro permanece para a próxima execução. Isso fornece entrega pelo menos uma vez: se o broker aceitar e o processo cair antes da remoção, o evento poderá ser publicado novamente, então os efeitos dos listeners devem ser idempotentes. Em produção fora do Compose, mantenha um scheduler Laravel ativo (`php artisan schedule:work` ou cron para `schedule:run`). A configuração aponta falhas definitivas do listener para `failed_jobs`, cuja tabela precisa ser provisionada à parte para usar o armazenamento de falhas em banco. [Configuração de filas](config/queue.php)

## API de autenticação

| Rota | Resultado esperado |
|---|---|
| `POST /register` | `201` com `id`, `name` e `email`. Recebe nome, e-mail, senha e confirmação. |
| `POST /login` | `200` com `access_token`, `refresh_token`, `expires_in` e `token_type`. Recebe e-mail e senha. |
| `POST /refresh` | `200` com um novo par. Recebe `refresh_token` no corpo. |
| `GET /me` | `200` com o usuário da sessão. Requer `Authorization: Bearer <access_token>`. |
| `POST /logout` | `204`. Requer o bearer token e revoga os tokens da sessão atual. |

O login usa o *password grant* do Passport, com as credenciais do cliente OAuth mantidas no servidor. Por padrão, o access token expira em 15 minutos e o refresh token em 14 dias. A renovação invalida o par anterior. O cliente deve serializar as chamadas a `/refresh` e substituir os dois tokens após a resposta. O refresh token é enviado no corpo da requisição, e seu armazenamento é responsabilidade do cliente. Os tempos são configuráveis em `AUTH_ACCESS_TOKEN_MINUTES` e `AUTH_REFRESH_TOKEN_DAYS` e afetam os próximos tokens emitidos. [Rotas](modules/Auth/Routes/auth.php) · [Emissão de tokens](modules/Auth/Support/PassportTokenIssuer.php) · [Configuração de tokens](config/tokens.php)

O tratamento de exceções da API retorna `{code, message}`. Erros de validação incluem `errors` por campo. Os códigos de autenticação permitem ao cliente distinguir as ações esperadas, mesmo quando a mensagem pública é a mesma. Os endpoints OAuth nativos do Passport mantêm seu próprio formato de erro.

| Código | HTTP | Significado |
|---|---|---|
| `1100` | `401` | Access token ausente, expirado ou revogado. |
| `1101` | `401` | Credenciais de login inválidas. |
| `1102` | `401` | Refresh token inválido, expirado ou já utilizado. |
| `1003` | `422` | Payload inválido. |
| `1004` | `429` | Limite de requisições atingido. A resposta mantém `Retry-After`. |
| `1001` / `1002` / `1000` | `404` / `405` / `500` | Recurso ausente, método inválido ou erro interno. |

O limite global é de 30 requisições por minuto por usuário ou IP. O módulo aplica ainda 3/min por IP no cadastro, 5/min por IP e 10/min por e-mail no login e 10/min por IP na renovação. [Handler](app/Exceptions/Handler.php) · [Limites por rota](modules/Auth/Providers/AuthModuleServiceProvider.php) · [Limite global](app/Providers/RouteServiceProvider.php)

## Execução local

A execução requer Git, Docker em execução e o comando `docker-compose`, usado pelo Makefile e pelos scripts. O fluxo principal usa `make`. No Windows, o mesmo ambiente pode ser preparado no WSL ou no Git Bash com `bash setup.sh` após copiar o `.env`.

```bash
git clone https://github.com/erichenriquesm/laravel-layer.git
cd laravel-layer
cp .env.example .env
make setup
docker-compose exec -T app php artisan key:generate
docker-compose exec -T app chown www-data:www-data storage/oauth-private.key storage/oauth-public.key
```

O setup sobe os contêineres, instala dependências, gera as chaves do Passport, executa as migrações e inicializa o cliente OAuth. O comando `make setup` recria as chaves do Passport com `--force`, o que invalida tokens locais emitidos com as chaves anteriores. A API fica disponível em `http://localhost:81`. Após a primeira configuração, `make up`, `make down` e `make restart` controlam o ambiente. [Makefile](Makefile) · [Compose de desenvolvimento](docker-compose.yml) · [Variáveis locais](.env.example)

O Compose inicia o broker, mas o consumidor é executado separadamente. O painel local do RabbitMQ fica em `http://localhost:15672`.

```bash
docker-compose exec -T app php artisan queue:work rabbitmq
```

## Testes e CI

```bash
make test
make test ARGS=--testsuite=Unit
make test ARGS=--testsuite=Feature
```

O Pest descobre as suítes em `modules/*/Tests/{Unit,Feature}`. A suíte `Unit` cobre DTOs, códigos de erro e o listener com um dublê do job. Os testes `Feature` exercitam rotas, persistência, rotação e revogação de tokens, rate limits e a substituição de actions no contêiner. A classe base abre e reverte uma transação por teste, inclusive na suíte `Unit`. O ambiente de testes usa a fila síncrona, então a suíte não comprova a entrega real pelo RabbitMQ. [Suítes](phpunit.xml) · [Classe base](tests/TestCase.php) · [Teste do listener](modules/Auth/Tests/Unit/SendWelcomeNotificationTest.php)

O GitHub Actions roda a suíte em Docker nos pull requests para `main`. Outro job constrói a imagem de produção e verifica `/health`, uma resposta de validação de `/login` e a parada do contêiner via `SIGTERM`. [Workflow de CI](.github/workflows/ci.yml)

## Imagem de produção

```bash
docker build --target production -t laravel-layer .
```

O alvo `production` inclui nginx e PHP-FPM na mesma imagem. O HTTP atende na porta `8080` e `GET /health` retorna `200 pong` pelo FPM, sem consultar as dependências da aplicação. O entrypoint gera os caches de configuração, rotas e eventos na inicialização, envia logs para stdout/stderr e coordena a parada do nginx e do FPM. [Dockerfile](Dockerfile) · [Entrypoint](docker/production/entrypoint.sh)

O ambiente de implantação fornece `APP_KEY`, o conteúdo de `PASSPORT_PRIVATE_KEY` e `PASSPORT_PUBLIC_KEY`, `PASSPORT_PASSWORD_CLIENT_SECRET` e as configurações de MySQL, Redis e RabbitMQ. Réplicas que emitem e validam os mesmos tokens compartilham as chaves do Passport. O segredo do cliente deve corresponder ao inicializado pelo seeder. A mesma imagem aceita `php artisan queue:work rabbitmq` para um processo separado e `php artisan migrate --force` para a etapa de migração. Em ECS, o health check deve ser configurado também na definição da tarefa. [Seeder](database/seeders/PassportSeeder.php) · [Configuração do nginx](docker/production/nginx.conf)
