# Laravel Layer — Base para novos projetos

Starter de API com Laravel 12, módulos e arquitetura pragmática de portas de entrada. O Keycloak gerencia cadastro, login, recuperação de senha e autenticação de dois fatores. A API valida o estado da sessão e entrega o perfil autenticado em `GET /me`.

A stack inclui PHP 8.2, Spatie Laravel Data, MySQL 8.4.13.1, Redis, RabbitMQ, nginx e Pest. O Keycloak tem uma imagem independente baseada na versão 26.8.2-3. O Docker Compose sobe os serviços do Laravel.

## Arquitetura

Cada módulo registra suas rotas, contratos e bindings no próprio provider. Os controllers traduzem HTTP e delegam às actions. Os DTOs controlam os dados recebidos e retornados. O módulo Auth valida tokens por introspecção no Keycloak e associa a identidade externa a um ID local estável. [Módulo Auth](modules/Auth) · [Provider](modules/Auth/Providers/AuthModuleServiceProvider.php)

O login usa OpenID Connect com Authorization Code e PKCE. A pessoa informa e-mail e senha no Keycloak e, em seguida, o código do aplicativo autenticador. O cadastro exige confirmar o endereço de e-mail. A recuperação envia um link por e-mail e preserva o autenticador configurado.

O access token tem validade de 15 minutos. A sessão tem limite de 14 dias e o refresh token é rotativo. O logout OIDC encerra a sessão do provedor e invalida o acesso à API.

## Execução local

Instale Docker, Docker Compose e Python 3. Copie a configuração, gere a chave e inicie o Laravel.

```bash
cp .env.example .env
make setup
docker compose exec -T app php artisan key:generate
```

A API atende em `http://localhost:81`. O MySQL do projeto usa um volume persistente. Ao substituir uma instalação anterior com MySQL incompatível, o volume local do banco pode ser recriado, apagando seus dados de teste.

### Keycloak e MySQL independentes

Crie uma rede e um volume dedicados. O exemplo usa credenciais locais de teste. Em outros ambientes, forneça valores por um gerenciador de segredos.

```bash
docker network create laravel-layer-oidc
docker volume create laravel-layer-keycloak-mysql

docker run -d --name keycloak-db --network laravel-layer-oidc \
  -e MYSQL_DATABASE=keycloak -e MYSQL_USER=keycloak \
  -e MYSQL_PASSWORD=keycloak-local -e MYSQL_ROOT_PASSWORD=root-local \
  --mount source=laravel-layer-keycloak-mysql,target=/var/lib/mysql \
  mysql:8.4.13.1 --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci
```

Aguarde o banco iniciar e construa a imagem.

```bash
docker build -f Dockerfile.keycloak -t laravel-layer-keycloak .
docker run -d --name keycloak --network laravel-layer-oidc \
  -p 127.0.0.1:8082:8080 -p 127.0.0.1:9000:9000 \
  -e KC_HOSTNAME=http://localhost:8082 -e KC_HTTP_ENABLED=true \
  -e KC_DB_URL=jdbc:mysql://keycloak-db:3306/keycloak \
  -e KC_DB_USERNAME=keycloak -e KC_DB_PASSWORD=keycloak-local \
  -e KC_BOOTSTRAP_ADMIN_USERNAME=admin -e KC_BOOTSTRAP_ADMIN_PASSWORD=admin-local \
  --mount "type=bind,src=$PWD/docker/keycloak/realm,dst=/opt/keycloak/data/import,readonly" \
  laravel-layer-keycloak start --optimized --import-realm
```

O endpoint `http://localhost:9000/health/ready` retorna `UP` quando o servidor estiver pronto. O discovery fica em `http://localhost:8082/realms/laravel-layer/.well-known/openid-configuration`. A importação cria o realm se ele ainda não existir. O banco dedicado preserva usuários e configuração entre reinícios.

Para testar e-mails localmente, inicie um capturador SMTP na rede independente. O exemplo usa Mailpit.

```bash
docker run -d --name keycloak-mail --network laravel-layer-oidc \
  -p 127.0.0.1:8025:8025 axllent/mailpit:v1.27.8
```

Configure o cliente confidencial e o SMTP após o realm ficar pronto. Use o mesmo segredo em `KEYCLOAK_API_CLIENT_SECRET` no arquivo `.env` do Laravel.

```bash
export KC_BOOTSTRAP_ADMIN_USERNAME=admin
export KC_BOOTSTRAP_ADMIN_PASSWORD=admin-local
export KEYCLOAK_API_CLIENT_SECRET=local-api-client-secret
export KEYCLOAK_SMTP_HOST=keycloak-mail
export KEYCLOAK_SMTP_PORT=1025
export KEYCLOAK_SMTP_FROM=auth@example.test
python3 docker/keycloak/configure.py
```

O script aceita `KEYCLOAK_CONTAINER` para selecionar outro contêiner. Para SMTP autenticado, informe `KEYCLOAK_SMTP_USER` e `KEYCLOAK_SMTP_PASSWORD`. Use `KEYCLOAK_SMTP_STARTTLS=true` ou `KEYCLOAK_SMTP_SSL=true` conforme o servidor. As credenciais são fornecidas em runtime.

Conecte o Laravel à rede e atualize seu `.env`.

```bash
docker network connect laravel-layer-oidc "$(docker compose ps -q app)"
```

```dotenv
KEYCLOAK_ISSUER=http://localhost:8082/realms/laravel-layer
KEYCLOAK_INTROSPECTION_URL=http://keycloak:8080/realms/laravel-layer/protocol/openid-connect/token/introspect
KEYCLOAK_API_CLIENT_ID=laravel-layer-api
KEYCLOAK_API_CLIENT_SECRET=local-api-client-secret
KEYCLOAK_WEB_CLIENT_ID=laravel-layer-web
```

Após recriar o contêiner do Laravel, conecte-o novamente à rede. Reinicie o contêiner após alterar o ambiente e limpe o cache de configuração, se necessário. A caixa de entrada de teste fica em `http://localhost:8025`.

## Testar autenticação

Em um cliente OAuth como Postman Desktop, configure Authorization Code com PKCE S256. Use o cliente público `laravel-layer-web`, os endpoints publicados no discovery e os escopos `openid profile email`. Registre a URL de callback exata no cliente pelo console do Keycloak, disponível em `http://localhost:8082`.

Solicite o token. A tela do Keycloak oferece cadastro e recuperação de senha. Abra o e-mail de confirmação no Mailpit, conclua o cadastro e configure o autenticador. Após o login, use o access token como bearer.

```bash
curl -i http://localhost:81/me \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $KEYCLOAK_TEST_ACCESS_TOKEN"
```

A resposta contém `id`, `name` e `email`. A API responde `401` com código `1100` para token inválido e `503` com código `1103` quando o provedor está indisponível. A resposta `429` inclui `Retry-After`. As respostas OAuth seguem o contrato do Keycloak.

## Testes e imagem de produção

```bash
make test
make test ARGS=--testsuite=Unit
docker build --target production -t laravel-layer .
```

O Pest descobre os testes em `modules/*/Tests/{Unit,Feature}`. A imagem de produção do Laravel inclui nginx e PHP-FPM, atende na porta 8080 e expõe `GET /health`. O ambiente fornece `APP_KEY`, configurações das dependências e as variáveis Keycloak. O Keycloak usa imagem própria, banco persistente, hostname HTTPS e SMTP configurado para o ambiente. [Dockerfile Laravel](Dockerfile) · [Dockerfile Keycloak](Dockerfile.keycloak)
