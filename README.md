# Laravel Layer — Base para novos projetos

[![CI de pull requests](https://github.com/erichenriquesm/laravel-layer/actions/workflows/ci.yml/badge.svg?event=pull_request)](https://github.com/erichenriquesm/laravel-layer/actions/workflows/ci.yml)

Projeto base Laravel com **Docker**, **autenticação (Passport)**, **arquitetura hexagonal pragmática** (ports & adapters) e **testes em Pest**. Use como ponto de partida para novos backends.

### O que já vem

- **Auth**: registro, login e rota `/me` com Laravel Passport
- **Estrutura**: um diretório por módulo em `modules/`, com controllers, rotas, models, actions, contracts (ports), DTOs, provider e testes próprios
- **DTOs**: `spatie/laravel-data` fazendo validação de entrada (no lugar de form requests) e serialização de saída (no lugar de resources)
- **Testes**: Pest em `modules/<Módulo>/Tests/{Unit,Feature}`, escritos em Given/When/Then
- **Dev**: Docker Compose, Makefile e scripts `.sh` para setup idempotente (incl. `passport:keys --force`)
- **Filas**: containers **Redis** e **RabbitMQ**; trabalho em background por **evento de domínio + listener `ShouldQueue`** na conexão `rabbitmq`, processado por `php artisan queue:work rabbitmq` (a regra não conhece a fila)

---

## 🧩 Arquitetura: ports & adapters, de forma pragmática

A ideia central da arquitetura hexagonal é que a regra de negócio não conheça o mundo externo. Quem chama de fora entra por um **driver port** (porta de entrada), uma interface que a aplicação implementa. Quando a regra de negócio precisa alcançar um recurso externo — banco, HTTP de terceiro, fila —, ela o enxerga através de um **driven port** (porta de saída): uma interface que o próprio módulo define e chama, e que um **adapter** implementa. Aqui essa ideia é aplicada **até onde ela paga o próprio custo** — e o README é explícito sobre onde ela para.

### Módulos

Cada pasta em `modules/` é uma fatia vertical de uma área do negócio — `Auth`, `Billing` — com tudo o que ela precisa: controllers, middleware, rotas, models, casos de uso, DTOs, exceções, eventos, provider e testes. O `app/` guarda só a cola do framework: kernels, `Handler` de exceções, controller base, middlewares genéricos e o rate limit global. `Shared/` guarda só o que é comum a todos (contratos e códigos de erro gerais).

O nome é `modules/`, e não `domain/` ou `contexts/`, de propósito: cada pasta atravessa todas as camadas (aplicação, domínio e alguns adapters), e o projeto não modela bounded contexts no sentido do DDD estratégico. "Módulo" descreve o que existe sem prometer mais do que isso. Se um módulo ganhar entities ou value objects, eles ficam dentro dele (`modules/<Módulo>/ValueObjects/`), não numa camada separada.

### O que existe: driver ports

Cada caso de uso é uma **action** que implementa um **contract**. O contract é o driver port: é ele, e não a classe concreta, que o mundo externo enxerga.

```
modules/Auth/
├── Contracts/           ← driver ports (LoginContract, RegisterUserContract)
├── Actions/             ← implementações (Login, RegisterUser)
├── DTOs/                ← entrada e saída (LoginDTO, TokenPairDTO, UserDTO…)
├── Exceptions/          ← exceções do módulo (InvalidCredentialsException)
├── Events/ Listeners/   ← fatos do domínio e reações em fila (UserRegistered)
├── Http/                ← Controllers/ (AuthController) e Middleware/ (AuthMiddleware)
├── Models/              ← models Eloquent do módulo (User)
├── Routes/              ← rotas do módulo (auth.php)
├── Providers/           ← ServiceProviders: bindings, rotas, middleware, rate limits, eventos
└── Tests/{Unit,Feature}
```

O `AuthController` depende de `LoginContract`, nunca de `Login`. O adapter primário é o próprio controller: ele traduz HTTP em DTO, chama a porta e devolve um DTO.

```php
public function login(LoginDTO $input): TokenPairDTO
{
    return $this->loginAction->handle($input);
}
```

O ganho concreto disso aparece no teste: dá para substituir a implementação sem tocar no controller.

```php
$this->mock(LoginContract::class, function (MockInterface $mock) {
    $mock->shouldReceive('handle')->once()->andReturn(new TokenPairDTO('access', 'refresh', 900, 'Bearer'));
});
```

### O que não existe: driven ports

**As actions usam Eloquent, `Auth::attempt()` e o Passport diretamente.** Não há `UserRepositoryContract`, nem repositórios, nem abstração de persistência. O trabalho em background também não passa por um port: a action levanta um evento de domínio e um listener `ShouldQueue` reage — a regra anuncia um fato, não comanda a fila.

Isso é uma escolha, não um esquecimento. O preço de um driven port de banco em CRUD é alto — some a expressividade do query builder, aparecem DTOs de credencial, hasher e emissor de token — e o retorno (trocar o banco, testar sem ele) raramente se realiza. O trade-off aceito é: **queries simples, regra de negócio que precisa de banco para ser testada.** Por isso os testes de action ficam em `Tests/Feature`, não em `Tests/Unit`.

Se um dia a persistência precisar ser abstraída, o caminho é declarar o driven port em `modules/<Módulo>/Contracts/` e implementá-lo com um adapter **dentro do próprio módulo** — por exemplo em `modules/<Módulo>/Repositories/`. A action passa a depender do port, não do Eloquent.

### Bindings: no provider do módulo

Não existe arquivo central de bindings. Cada módulo declara os seus no seu diretório `Providers/`, usando o array `$bindings` nativo do Laravel:

```php
class AuthModuleServiceProvider extends ServiceProvider
{
    public array $bindings = [
        LoginContract::class        => Login::class,
        RegisterUserContract::class => RegisterUser::class,
    ];
}
```

O `boot()` do mesmo provider carrega as rotas do módulo, registra o alias de middleware, os rate limiters e o mapeamento evento→listener.

O `App\Providers\ModuleServiceProvider` descobre por convenção qualquer `*ServiceProvider` em `modules/*/Providers/` e o registra — um módulo pode ter mais de um. **Adicionar um módulo não exige editar nada dentro de `app/`.**

### Criando um novo módulo

Copie `modules/Auth` como molde:

```
modules/Billing/
├── Contracts/BillingContract.php               ← interface com handle(BillingDTO): SomeDTO
├── Actions/Billing.php                         ← implements BillingContract
├── DTOs/BillingDTO.php                         ← extends Spatie\LaravelData\Data
├── Http/Controllers/BillingController.php      ← um método = uma chamada de action
├── Routes/billing.php                          ← carregado no boot() do provider
├── Providers/BillingModuleServiceProvider.php  ← public array $bindings = [...]
└── Tests/{Unit,Feature}/
```

Rode `composer dump-autoload` e pronto — o provider é descoberto sozinho.

### Contrato HTTP

As respostas de sucesso são os próprios DTOs de saída, sem envelope. Toda resposta de erro tem a forma `{code, message}` (o `422` acrescenta `errors`), descrita em **Códigos de erro** abaixo.

| Rota | Sucesso | Erro |
|---|---|---|
| `POST /register` | `201` + `{id, name, email}` | `422` `{code, message, errors}` |
| `POST /login` | `200` + `{access_token, refresh_token, expires_in, token_type}` | `401` `{code, message}` / `422` |
| `POST /refresh` | `200` + mesmo par, rotacionado | `401` `{code, message}` / `422` |
| `POST /logout` | `204` | `401` `{code, message}` |
| `GET /me` | `200` + `{id, name, email}` | `401` `{code, message}` |

A validação vive nos atributos do DTO de entrada, não em form requests. O `Handler` força JSON em qualquer resposta de erro, já que a aplicação só expõe API.

### Códigos de erro

**Toda** resposta de erro tem a mesma forma, e sempre traz um `code` numérico estável. O cliente decide o que fazer olhando só para ele — nunca para a mensagem, nem só para o status, que é ambíguo (`401` tanto pode ser "senha errada" quanto "token expirado", e a reação é diferente).

O número é **opaco de propósito**: a resposta não deve dizer a quem ataca o que exatamente falhou. A `message` que acompanha é genérica (todo erro de autenticação responde `Authentication failed`); o significado real de cada código vive no enum, para log interno. O front mantém o seu próprio mapa `código → texto` para exibir ao usuário.

```json
{ "code": 1101, "message": "Authentication failed" }
```

Só o `422` acrescenta um campo, `errors`, com a lista de campos inválidos.

| Código | Status | Quando |
|---|---|---|
| `1100` | `401` | Sem access token, ou ele expirou/foi revogado. **Chame `/refresh`.** |
| `1101` | `401` | Email ou senha errados no `/login`. Não tente refresh. |
| `1102` | `401` | Refresh token inválido, expirado ou já usado. **Mande para o login.** |
| `1003` | `422` | Payload inválido. Veja `errors`. |
| `1004` | `429` | Respeite o header `Retry-After`. |
| `1001` | `404` | Rota ou recurso inexistente. |
| `1002` | `405` | Método HTTP errado para a rota. |
| `1000` | `500` | Falha no servidor. |

Repare que `1100` e `1102` são ambos `401` e pedem reações **opostas**: o primeiro manda renovar, o segundo manda deslogar. É exatamente por isso que o código existe separado do status. Os três `401` de autenticação compartilham a **mesma** `message` — só o número os distingue, e só quem tem o catálogo o interpreta.

Os catálogos são enums `int`: `Modules\Auth\Exceptions\AuthErrorCode` (faixa 1100-1199) e `Modules\Shared\Exceptions\GeneralErrorCode` (1000-1099). Cada caso tem `description()` (o significado real, para log) e `publicMessage()` (o texto seguro que vai ao cliente). Um módulo novo declara o seu próprio enum na sua faixa, e uma exceção entra no contrato implementando `Modules\Shared\Contracts\HasErrorCode`.

Cuidados embutidos no `Handler`:

**O cliente só recebe `publicMessage()`.** A mensagem real da exceção nunca chega ao fio, então um email inexistente e uma senha errada são indistinguíveis (sem enumeração de contas), e um `500` nunca ecoa uma query, um caminho de arquivo ou uma chave de API. Só com `APP_DEBUG=true` a resposta ganha um bloco `debug` com a classe e a linha — nunca a mensagem.

---

## 🔑 Tokens: expiração, rotação e logout

O `/login` usa o **password grant** do Passport (habilitado em `AuthModuleServiceProvider`, já que o Passport 11+ o desliga por padrão). O `client_id` e o `client_secret` do password grant client ficam no servidor — o cliente da API nunca os vê.

Há dois tokens, com propósitos diferentes. O **access token** é curto e viaja em toda requisição. O **refresh token** é longo, fica guardado e só é usado para obter um access token novo. A ideia é que o token exposto o tempo todo valha pouco tempo.

### Como o front deve buscar um token novo

1. `POST /login` devolve `access_token`, `refresh_token`, `expires_in` (segundos) e `token_type`.
2. O cliente guarda os dois e envia `Authorization: Bearer <access_token>` em cada requisição.
3. Quando o access token expira, a API responde **`401`**.
4. Ao ver esse `401`, o cliente chama `POST /refresh` com `{"refresh_token": "..."}` no corpo e recebe **um par novo**, com um novo refresh token junto.
5. O cliente **substitui os dois tokens** e repete a requisição original.
6. Se o `/refresh` também responder `401`, não há como recuperar: o refresh token expirou, foi revogado ou já foi usado. O cliente descarta tudo e manda o usuário para a tela de login.

Quatro detalhes que costumam morder quem implementa o cliente:

**O refresh token é de uso único.** A rotação revoga o antigo. Se você guardar só o access token novo e continuar mandando o refresh token velho, a próxima chamada ao `/refresh` devolve `401` mesmo dentro do prazo de 14 dias.

**A rotação também mata o access token antigo, na hora.** Ele não fica valendo até o `expires_in` acabar: o `/refresh` o revoga junto. Requisições em voo que ainda carregam o token velho vão tomar `401`. É outra razão para serializar o refresh, e para trocar os dois tokens de uma vez.

**Não dispare vários `/refresh` em paralelo.** Se cinco requisições tomarem `401` ao mesmo tempo e cada uma chamar `/refresh`, a primeira rotaciona e invalida o token que as outras quatro estão usando — elas tomam `401` e derrubam a sessão. O cliente precisa serializar: o primeiro `401` dispara o refresh, os demais esperam o resultado dele.

**`/refresh` não usa `Authorization`.** Ele é a saída de emergência para quando o access token não vale mais. Mandar o access token expirado no header não atrapalha, mas não serve para nada.

O `POST /logout` (esse sim autenticado) revoga o access token **e** o refresh token daquela sessão. As outras sessões do mesmo usuário continuam válidas.

### Onde o cliente guarda o refresh token

Ele vale 14 dias e permite emitir access tokens novos, então é o segredo mais valioso que o cliente carrega.

Em **app nativo ou mobile**, use o armazenamento seguro da plataforma (Keychain, Keystore).

Em **SPA no navegador**, saiba o que está aceitando: um refresh token em `localStorage` é legível por qualquer XSS na sua página, e quem o roubar renova o acesso por duas semanas. Se esse risco não for aceitável, o caminho é servir o refresh token num cookie `httpOnly; Secure; SameSite` e ler dele no `/refresh` — o que exige proteção CSRF e sai do padrão da RFC. Este projeto usa o corpo da requisição, como manda a [RFC 6749 §6](https://datatracker.ietf.org/doc/html/rfc6749#section-6).

### Ajustando os tempos de expiração

Os tempos vivem em [`config/tokens.php`](config/tokens.php) e são lidos do `.env`. Não há valor hardcoded no código.

```
AUTH_ACCESS_TOKEN_MINUTES=15   # vida do access token
AUTH_REFRESH_TOKEN_DAYS=14     # por quanto tempo o usuário fica logado sem digitar a senha
```

Depois de mudar, rode `php artisan config:clear` (ou reinicie o container). Os valores são aplicados em `Modules\Auth\Providers\AuthModuleServiceProvider`, e **tokens já emitidos mantêm a validade que tinham** — a mudança só afeta os próximos.

Ao escolher os números, o trade-off é este: encurtar o access token reduz a janela em que um token vazado é útil, ao custo de mais chamadas ao `/refresh`. Encurtar o refresh token força o usuário a digitar a senha com mais frequência.

Sem essa configuração o Passport expira **tudo em um ano** — foi o default herdado até este projeto passar a definir os três valores. Um token vazado seria utilizável por 12 meses.

### Rate limit dos endpoints de autenticação

| Rota | Limite |
|---|---|
| `POST /login` | 5/min por IP **e** 10/min por email |
| `POST /register` | 3/min por IP |
| `POST /refresh` | 10/min por IP |
| Todas as rotas | 30/min por usuário ou IP |

---

## 🚀 Como usar como base

```bash
# Clone o repositório
git clone https://github.com/erichenriquesm/laravel-layer.git meu-projeto && cd meu-projeto

# Copie o ambiente e ajuste se precisar (DB, etc.)
cp .env.example .env

# Sobe containers, instala deps, gera keys do Passport, migra e seed
make setup
```

Depois disso, a API estará no ar (rotas de auth em `modules/Auth/Routes/auth.php`).

```bash
# Todos os testes
docker compose exec app php artisan test

# Só os testes rápidos (DTOs e enums): sem query nem request HTTP
docker compose exec app php artisan test --testsuite=Unit
```

---

## 📬 Filas: Redis + RabbitMQ

O ambiente já inclui os containers **Redis** (porta 6379) e **RabbitMQ** (AMQP 5672, management 15672). Não há camada de fila própria, e a **regra de negócio não conhece o mecanismo de deferimento**: a action levanta um **evento de domínio** (um fato) e segue; um **listener** `ShouldQueue` faz o trabalho em background. A conexão padrão é a `rabbitmq` (`QUEUE_CONNECTION` no `.env`), provida pelo pacote `vladimir-yuldashev/laravel-queue-rabbitmq`; o framework serializa, entrega e reprocessa. Nenhum driven port no caminho.

### Levantar um fato

A action injeta `Illuminate\Contracts\Events\Dispatcher` e dispara o evento — nunca um Job, nunca a fila. `Modules\Auth` é o exemplo real (`RegisterUser` → `UserRegistered` → `SendWelcomeNotification`):

```php
use Modules\Auth\Events\UserRegistered;

// dentro da action, depois de criar o usuário:
$this->events->dispatch(new UserRegistered($user->id));
```

O mapeamento evento→listener vive no provider do próprio módulo (nada em `app/`):

```php
// AuthModuleServiceProvider::boot()
Event::listen(UserRegistered::class, SendWelcomeNotification::class);
```

### O listener faz o trabalho

Um listener `ShouldQueue` roda na conexão padrão (rabbitmq). `$tries`/`$backoff` limitam as tentativas e `release()` devolve ao broker numa falha transitória — o RabbitMQ reentrega e `attempts()` conta as entregas, então o requeue é limitado por `$tries`:

```php
class SendWelcomeNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;
    public int $backoff = 5;

    public function handle(UserRegistered $event): void
    {
        if (! $this->readyToRun()) {
            // falha transitória → devolve ao broker; depois de $tries vai para failed_jobs
            $this->release($this->backoff);

            return;
        }

        // ... trabalho (enviar a mensagem de boas-vindas) ...
    }
}
```

### Processar a fila

Dentro do container (ou no host com PHP/RabbitMQ configurados):

```bash
# consome a conexão rabbitmq (roda até encerrar)
php artisan queue:work rabbitmq

# opções úteis: tentativas, timeout, backoff, parar quando esvaziar
php artisan queue:work rabbitmq --tries=3 --timeout=60 --stop-when-empty
```

### Gerenciadores de processos (PM2, systemd, etc.)

Para manter o worker rodando em produção, use um gerenciador de processos. Exemplo com **PM2**:

```bash
# Instalar PM2: npm i -g pm2

# Processar a conexão rabbitmq com 2 instâncias e reinício automático
pm2 start "php artisan queue:work rabbitmq" --name worker -i 2

# Ou via container
pm2 start "docker-compose exec -T app php artisan queue:work rabbitmq" --name worker
```

Com **systemd**, crie um unit que execute `php artisan queue:work rabbitmq` e use `Restart=always`. Em todos os casos, o worker consome da fila RabbitMQ configurada no `.env` (`RABBITMQ_HOST`, `RABBITMQ_PORT`, etc.).

---

## 🚢 Produção (ECS, Kubernetes ou outro orquestrador)

O `Dockerfile` tem dois alvos. O `development` é o que o `docker-compose` usa localmente (só PHP-FPM, código montado por volume, nginx em outro container). O `production` é uma **imagem única** com nginx + PHP-FPM e o código dentro, pronta para rodar sozinha:

```bash
docker build --target production -t laravel-layer .
```

| | |
|---|---|
| Porta | `8080` (HTTP). O FPM escuta só em `127.0.0.1:9000`, dentro do container |
| Health check | `GET /health` → `200 pong`. Checa nginx e FPM sem subir o Laravel |
| Logs | tudo em stdout/stderr (acesso do nginx, erros do PHP, `LOG_CHANNEL=stderr`) |
| Parada | `SIGTERM` → nginx para de aceitar e termina as requisições em voo, depois o FPM. Sai com `0` |
| Falha | se o nginx ou o FPM morrer, o container sai com erro e o orquestrador repõe a task |

### Variáveis de ambiente

Não existe `.env` na imagem (o `.dockerignore` barra). Tudo vem da task definition, com os segredos no Secrets Manager/SSM:

| Variável | Obrigatória | Observação |
|---|---|---|
| `APP_KEY` | sim | `php artisan key:generate --show` |
| `PASSPORT_PRIVATE_KEY` / `PASSPORT_PUBLIC_KEY` | sim | conteúdo das chaves (não o caminho). **As mesmas em todas as tasks**, senão um token emitido por uma é recusado pela outra |
| `PASSPORT_PASSWORD_CLIENT_SECRET` | sim | o mesmo usado no `PassportSeeder` |
| `DB_*`, `REDIS_*`, `RABBITMQ_*`, `CACHE_DRIVER`, `QUEUE_CONNECTION` | sim | como no `.env.example` |
| `PHP_FPM_PM_MAX_CHILDREN` | não | padrão `12`, pensado para 1 GB de memória (~60 MB por worker). Ajuste junto com a memória da task |
| `PHP_FPM_REQUEST_TERMINATE_TIMEOUT` | não | padrão `60s`, alinhado ao idle timeout do ALB |

Os caches de config, rotas e eventos são gerados **na subida do container**, não no build, porque o ambiente só existe nessa hora.

### Um serviço, três usos

A mesma imagem roda qualquer comando no lugar do servidor web:

```bash
# web (padrão)
docker run laravel-layer

# worker da fila: um serviço ECS separado, com outro command
docker run laravel-layer php artisan queue:work rabbitmq --tries=3

# migrações: task avulsa no deploy, antes de trocar o serviço web
docker run laravel-layer php artisan migrate --force
```

### Na task definition (ECS)

- `portMappings`: `8080`, e o target group do ALB aponta para ela com health check em `/health`.
- `healthCheck` do container: `["CMD-SHELL", "curl -fsS http://127.0.0.1:8080/health || exit 1"]` (o `HEALTHCHECK` do Dockerfile é ignorado pelo ECS).
- `stopTimeout`: maior que a requisição mais longa (ex.: `30`).
- Atrás do ALB, o nginx recupera o IP real do cliente pelo `X-Forwarded-For` (só confia em IPs privados) e repassa o HTTPS para o PHP. Por isso os rate limits por IP valem por cliente, e não para o load balancer inteiro.

---

# 🛠️ Setup do Projeto com Docker

Este projeto utiliza **Docker** para configurar e gerenciar o ambiente de desenvolvimento.  
Você pode rodá-lo tanto em **Linux/macOS** (usando `make`) quanto no **Windows** (executando os arquivos `.sh`).  

---

## 📌 Comandos para Linux/macOS (`Makefile`)

Para rodar os comandos no **Linux/macOS**, basta executar:

```bash
make <comando>
```

### 🎯 **Comandos disponíveis**
| Comando          | Descrição |
|-----------------|-----------|
| `make up`       | Sobe os containers Docker |
| `make down`     | Para e remove os containers |
| `make restart`  | Reinicia os containers |
| `make setup`    | Realiza o setup completo (sobe os containers, roda as migrações e seeds) |

---

## 📌 Comandos para Windows (`.sh` scripts)

No **Windows**, use os scripts `.sh` para executar os mesmos comandos.  
Certifique-se de ter **Git Bash** ou **WSL** instalado para rodar os scripts.

### 🎯 **Scripts disponíveis**
| Script         | Descrição |
|---------------|-----------|
| `up.sh`       | Sobe os containers Docker |
| `down.sh`     | Para e remove os containers |
| `restart.sh`  | Reinicia os containers |
| `setup.sh`    | Realiza o setup completo (sobe os containers, roda as migrações e seeds) |

---

## 🚀 **Como rodar no Windows?**
Abra o terminal **Git Bash** ou **WSL** e execute:

```bash
./setup.sh
```

Isso iniciará o projeto automaticamente.

Se precisar apenas subir os containers:

```bash
./up.sh
```

Para derrubar:

```bash
./down.sh
```

---

## 🏠️ **Configuração do Docker**
Caso esteja rodando pela primeira vez, copie o exemplo e ajuste as variáveis: `cp .env.example .env`.  
Variáveis essenciais (exemplo):

```
DB_DATABASE=nome_do_banco
DB_USERNAME=layer
DB_PASSWORD=layer
```

Agora é só rodar o `setup` e começar a desenvolver! 🚀🔥

