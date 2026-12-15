.PHONY: setup up down wait-db migrate seed test

setup: up wait-db boot-environment migrate
	@echo "✅ Setup concluído!"

restart: down up
	@echo "✅ Restart concluído!"

up:
	@echo "🚀 Subindo os containers..."
	@docker-compose up -d

down:
	@echo "🛑 Derrubando os containers..."
	@docker-compose down

wait-db:
	@echo "⏳ Aguardando o MySQL ficar pronto..."
	@until docker-compose exec db mysqladmin ping -h"localhost" --silent; do \
		sleep 2; \
	done

boot-environment:
	@docker-compose exec app composer install

migrate:
	@echo "📌 Rodando as migrações..."
	@docker-compose exec app php artisan migrate --force

test:
	@docker-compose exec -T app php artisan test $(ARGS)
