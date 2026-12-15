#!/usr/bin/env bash
set -euo pipefail

project_root=$(cd "$(dirname "$0")/../.." && pwd)
network="keycloak-smoke-$$"
db="${network}-db"
server="${network}-server"
mail="${network}-mail"
api="${network}-api"
image="${network}:test"

cleanup() {
    docker rm -f "$server" "$db" "$mail" "$api" >/dev/null 2>&1 || true
    docker network rm "$network" >/dev/null 2>&1 || true
    docker image rm "$image" >/dev/null 2>&1 || true
}
trap cleanup EXIT

docker network create "$network" >/dev/null
docker run -d --name "$mail" --network "$network" --network-alias mail -p 127.0.0.1:8025:8025 mailhog/mailhog:v1.0.1 >/dev/null
docker run -d --name "$db" --network "$network" --network-alias keycloak-db \
    -e MYSQL_DATABASE=keycloak -e MYSQL_USER=keycloak -e MYSQL_PASSWORD=test-password \
    -e MYSQL_ROOT_PASSWORD=test-root mysql:8.4.13.1 \
    --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci >/dev/null

ready=false
for attempt in $(seq 1 90); do
    if docker exec "$db" mysqladmin ping -h 127.0.0.1 -u keycloak -ptest-password --silent >/dev/null 2>&1; then
        ready=true
        break
    fi
    sleep 2
done
[ "$ready" = true ] || { docker logs "$db"; exit 1; }
test "$(docker exec "$db" mysql -ukeycloak -ptest-password -Nse 'SELECT VERSION()' 2>/dev/null)" = '8.4.13'

docker build -f "$project_root/Dockerfile.keycloak" -t "$image" "$project_root"
docker run -d --name "$server" --network "$network" --network-alias keycloak \
    -p 127.0.0.1:8082:8080 -p 127.0.0.1:9000:9000 \
    -e KC_HOSTNAME=http://localhost:8082 -e KC_HTTP_ENABLED=true -e KC_CACHE=local \
    -e KC_DB_URL=jdbc:mysql://keycloak-db:3306/keycloak \
    -e KC_DB_USERNAME=keycloak -e KC_DB_PASSWORD=test-password \
    -e KC_BOOTSTRAP_ADMIN_USERNAME=admin -e KC_BOOTSTRAP_ADMIN_PASSWORD=test-admin-password \
    -v "$project_root/docker/keycloak/realm:/opt/keycloak/data/import:ro" \
    "$image" start --optimized --import-realm >/dev/null

ready=false
for attempt in $(seq 1 120); do
    if curl --connect-timeout 1 --max-time 2 -fsS http://localhost:9000/health/ready >/dev/null 2>&1; then
        ready=true
        break
    fi
    sleep 2
done
[ "$ready" = true ] || { docker logs "$server"; exit 1; }
curl --connect-timeout 2 --max-time 5 -fsS http://localhost:8082/realms/laravel-layer/.well-known/openid-configuration | \
    python3 -c 'import json,sys; d=json.load(sys.stdin); assert d["issuer"] == "http://localhost:8082/realms/laravel-layer"; assert d["authorization_endpoint"].startswith(d["issuer"]); assert d["token_endpoint"].startswith(d["issuer"])'

KEYCLOAK_CONTAINER="$server" KC_BOOTSTRAP_ADMIN_USERNAME=admin KC_BOOTSTRAP_ADMIN_PASSWORD=test-admin-password \
    KEYCLOAK_API_CLIENT_SECRET=test-api-secret KEYCLOAK_SMTP_HOST=mail KEYCLOAK_SMTP_FROM=test@example.test \
    python3 "$project_root/docker/keycloak/configure.py"
if [ "${KEYCLOAK_TEST_LARAVEL:-0}" = 1 ]; then
    docker run -d --name "$api" --network laravel-layer_default --env-file "$project_root/.env" \
        -e KEYCLOAK_ISSUER=http://localhost:8082/realms/laravel-layer \
        -e KEYCLOAK_INTROSPECTION_URL=http://keycloak:8080/realms/laravel-layer/protocol/openid-connect/token/introspect \
        -e KEYCLOAK_API_CLIENT_ID=laravel-layer-api -e KEYCLOAK_API_CLIENT_SECRET=test-api-secret \
        -e KEYCLOAK_WEB_CLIENT_ID=laravel-layer-web -p 127.0.0.1:3088:3088 \
        -v "$project_root:/var/www" -w /var/www laravel-layer-app php artisan serve --host=0.0.0.0 --port=3088 >/dev/null
    docker network connect "$network" "$api"
    docker exec "$api" php -r 'echo "Keycloak DNS: ".gethostbyname("keycloak").PHP_EOL;'
    docker exec "$api" php -r 'echo "Keycloak HTTP: ".(file_get_contents("http://keycloak:8080/realms/laravel-layer/.well-known/openid-configuration") !== false ? "ok" : "failed").PHP_EOL;'
    export KEYCLOAK_TEST_API_URL=http://localhost:3088
fi
python3 "$project_root/docker/keycloak-tests/flow.py"

docker restart "$server" >/dev/null
ready=false
for attempt in $(seq 1 120); do
    if curl --connect-timeout 1 --max-time 2 -fsS http://localhost:9000/health/ready >/dev/null 2>&1; then
        ready=true
        break
    fi
    sleep 2
done
[ "$ready" = true ] || { docker logs "$server"; exit 1; }
curl --connect-timeout 2 --max-time 5 -fsS http://localhost:8082/realms/laravel-layer/.well-known/openid-configuration >/dev/null
