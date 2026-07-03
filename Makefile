SHELL := /bin/bash
DC := docker compose

.PHONY: up down provision wp logs test lint phpcs assets audit deploy-staging deploy-prod backup cf-plan cf-apply worker-dev

up:            ## Start the local stack
	@test -f .env || cp .env.example .env
	composer install
	$(DC) up -d --build

down:
	$(DC) down

provision:     ## Install WordPress, configure WooCommerce, seed plants + gift cards
	$(DC) run --rm cli bash /scripts/provision.sh

wp:            ## make wp ARGS="rootbound ship-window --state=TX"
	$(DC) run --rm cli wp $(ARGS)

logs:
	$(DC) logs -f --tail=100

test:
	vendor/bin/phpunit --testdox

lint:
	composer lint

phpcs:
	vendor/bin/phpcs

assets:
	cd wp-content/themes/rootbound-elementor && npm ci && npm run build

audit:
	$(DC) run --rm cli wp rootbound audit

deploy-staging:
	./infra/godaddy/deploy.sh staging

deploy-prod:
	./infra/godaddy/deploy.sh production

backup:
	./infra/godaddy/backup.sh production

cf-plan:
	cd infra/cloudflare && terraform init -upgrade && terraform plan

cf-apply:
	cd infra/cloudflare && terraform apply

worker-dev:    ## Run the geo-hint Worker locally against the Docker site
	cd infra/cloudflare/workers && npx wrangler dev geo-hint.js --var ORIGIN:http://localhost:8090
