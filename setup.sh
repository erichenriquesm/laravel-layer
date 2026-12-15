#!/bin/bash

echo "🚀 Subindo os containers..."
docker-compose up -d

echo "⏳ Aguardando o MySQL ficar pronto..."
until docker-compose exec db mysqladmin ping -h"localhost" --silent; do
    sleep 2
done

docker-compose exec app composer install
docker-compose exec app chown -R www-data:www-data storage/


echo "📌 Rodando as migrações..."
docker-compose exec app php artisan migrate --force

echo "✅ Setup concluído!"
