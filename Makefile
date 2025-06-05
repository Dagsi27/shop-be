# Executables (local)
DOCKER = docker-compose -f .docker/local/docker-compose.yml --env-file ./.env.local
EXEC = $(DOCKER) exec sb-app

## —— Docker 🐳 ————————————————————————————————————————————————————————————————
build: ## Builds the Docker images
	@$(DOCKER) build --no-cache

up: ## Start the docker hub in detached mode (no logs)
	@$(DOCKER) up -d

down: ## Stop the docker hub
	@$(DOCKER) down

cli: ## Run Container (Go inside)
	@$(EXEC) bash

ps: ## Run Container (Go inside)
	@$(DOCKER) ps

test-migration: ## migration with factory
	@echo "Running migrations..."
	@$(EXEC) php bin/console doctrine:migrations:migrate
	@echo "Loading fixtures..."
	@$(EXEC) php bin/console doctrine:fixtures:load

setup-win: ## It's for first running in Windows
	IF NOT EXIST ".env.local" COPY ".env.local.example" ".env.local"
	IF NOT EXIST ".env" COPY ".env.example" ".env"
	@$(DOCKER) build --no-cache
	@$(EXEC) composer install --no-interaction --prefer-dist --no-progress
	@$(DOCKER) up -d

setup-linux: ## It's for first running in Linux
	@cp -n .env.local.example .env.local || true
	@cp -n .env.example .env || true
	@$(DOCKER) build --no-cache
	@$(EXEC) composer install --no-interaction --prefer-dist --no-progress
	@$(DOCKER) up -d

migrate: ## execute migrations
	@$(EXEC) php bin/console doctrine:migrations:migrate

factory: ## Run factory
	@$(EXEC) php bin/console doctrine:fixtures:load

generate-migration: ## Generate migration
	@$(EXEC) php bin/console doctrine:migrations:diff

truncate: ## Truncate database
	php bin/console doctrine:database:drop --force
	php bin/console doctrine:database:create
	php bin/console doctrine:schema:update --force

swagger: ## Generate swagger
	@$(EXEC) bash -c "php bin/console nelmio:apidoc:dump --format=json > public/swagger.json"



