.PHONY: help build up down restart logs shell test lint format

# Default target
help: ## Show this help message
	@echo 'Usage: make [target]'
	@echo ''
	@echo 'Targets:'
	@awk 'BEGIN {FS = ":.*?## "} /^[a-zA-Z_-]+:.*?## / {printf "  %-15s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

# Docker commands
build: ## Build Docker containers
	docker-compose build

up: ## Start all services
	docker-compose up -d

down: ## Stop all services
	docker-compose down

restart: ## Restart all services
	docker-compose restart

logs: ## Show logs for all services
	docker-compose logs -f

logs-app: ## Show logs for app service
	docker-compose logs -f app

# Development commands
shell: ## Access app container shell
	docker-compose exec app bash

shell-dev: ## Access dev-tools container shell
	docker-compose --profile dev exec dev-tools bash

# Database commands
migrate: ## Run database migrations
	docker-compose exec app php artisan migrate

migrate-fresh: ## Fresh migration with seeding
	docker-compose exec app php artisan migrate:fresh --seed

seed: ## Run database seeders
	docker-compose exec app php artisan db:seed

# Testing commands
test: ## Run all tests
	docker-compose exec app php artisan test

test-frontend: ## Run frontend tests
	docker-compose exec app pnpm test --run

test-coverage: ## Run tests with coverage
	docker-compose exec app pnpm test:coverage --run

# Code quality commands
lint: ## Run all linters
	docker-compose exec app pnpm lint
	docker-compose exec app vendor/bin/php-cs-fixer fix --dry-run

lint-fix: ## Fix linting issues
	docker-compose exec app pnpm lint:fix
	docker-compose exec app vendor/bin/php-cs-fixer fix

format: ## Format code
	docker-compose exec app pnpm format

format-check: ## Check code formatting
	docker-compose exec app pnpm format:check

type-check: ## Run TypeScript type checking
	docker-compose exec app pnpm type-check

# Asset commands
dev: ## Start Vite development server
	docker-compose exec app pnpm dev

build-assets: ## Build production assets
	docker-compose exec app pnpm build

# Installation commands
install: ## Install all dependencies
	docker-compose exec app composer install
	docker-compose exec app pnpm install

install-dev: ## Install development dependencies
	docker-compose --profile dev up -d dev-tools
	docker-compose --profile dev exec dev-tools composer install
	docker-compose --profile dev exec dev-tools pnpm install

# Cache commands
cache-clear: ## Clear all caches
	docker-compose exec app php artisan cache:clear
	docker-compose exec app php artisan config:clear
	docker-compose exec app php artisan route:clear
	docker-compose exec app php artisan view:clear

optimize: ## Optimize application
	docker-compose exec app php artisan config:cache
	docker-compose exec app php artisan route:cache
	docker-compose exec app php artisan view:cache

# Setup commands
setup: build up install migrate ## Complete setup for new environment
	@echo "Setup complete! Application is running at http://localhost:8000"

setup-dev: setup ## Setup with development tools
	docker-compose --profile dev up -d dev-tools
	@echo "Development environment ready!"