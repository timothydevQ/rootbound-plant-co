SHELL := /bin/bash
DC := docker compose

.PHONY: up down provision wp logs test lint phpcs assets audit deploy-staging deploy-prod backup cf-plan cf-apply worker-dev

up:            ## Start the local stack
	@test -f .env || cp .env.example .env
	composer install
	$(DC) up -d --build

down:
	$(DC) down
