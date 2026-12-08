# Alle Befehle für die lokale Entwicklung in Docker.
# Aufruf aus Git Bash (z. B. Terminal in PhpStorm auf Git Bash stellen): make <ziel>
# Übersicht: make help        Doku: docs/deployment.md, Teil A

SHELL := bash
# Git Bash würde Linux-Pfade wie /app in Windows-Pfade umschreiben, bevor sie bei Docker ankommen
export MSYS_NO_PATHCONV := 1

COMPOSE := docker compose
EXEC    := $(COMPOSE) exec app
CONSOLE := $(EXEC) php bin/console

.DEFAULT_GOAL := help
.PHONY: help docker-init docker-up docker-down docker-build docker-restart docker-shell docker-logs docker-ps \
        worker-up worker-down worker-logs \
        composer-install fe-install fe-watch fe-build \
        migrate migration db-shell db-pull-live \
        cache-clear test-db test phpstan \
        prod-test prod-test-down

help: ## Diese Übersicht
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2}'

## ---------- Docker ----------

docker-init: ## Erstes Mal / nach git pull: bauen, starten, composer + yarn install, Migrationen
	$(COMPOSE) up -d --build --wait app
	$(EXEC) composer install --no-interaction
	$(EXEC) yarn install --frozen-lockfile
	$(MAKE) db-pull-live ARGS=-y
	$(CONSOLE) doctrine:migrations:migrate --no-interaction --allow-no-migration
	@echo ""
	@echo "Läuft: http://localhost:8000   Frontend-Watcher: make fe-watch"

docker-up: ## Täglich: DB + App starten -> http://localhost:8000
	$(COMPOSE) up -d --wait app
	@echo ""
	@echo "Läuft: http://localhost:8000   Frontend-Watcher: make fe-watch"

docker-down: ## Alles stoppen (Daten bleiben erhalten)
	$(COMPOSE) --profile worker --profile prod-test down

docker-build: ## Dev-Image neu bauen (z. B. nach Änderungen am Dockerfile)
	$(COMPOSE) build app

docker-restart: ## App-Container neu starten
	$(COMPOSE) restart app

docker-shell: ## Shell im App-Container (dort z. B. yarn, composer, bin/console)
	$(EXEC) bash

docker-logs: ## Logs des App-Containers verfolgen
	$(COMPOSE) logs -f app

docker-ps: ## Status aller Container
	$(COMPOSE) ps -a

## ---------- Worker (Scheduler) ----------

worker-up: ## Scheduler-Worker starten (Achtung: spricht mit den echten Geräten)
	$(COMPOSE) --profile worker up -d worker

worker-down: ## Scheduler-Worker stoppen
	$(COMPOSE) --profile worker stop worker

worker-logs: ## Logs des Workers verfolgen
	$(COMPOSE) logs -f worker

## ---------- Abhängigkeiten & Frontend ----------

composer-install: ## composer install im Container
	$(EXEC) composer install --no-interaction

fe-install: ## yarn install im Container
	$(EXEC) yarn install --frozen-lockfile

fe-watch: ## Frontend-Watcher (Encore) im Container, beenden mit Strg+C
	$(EXEC) yarn watch

fe-build: ## Frontend einmal bauen (Produktion)
	$(EXEC) yarn build

## ---------- Datenbank ----------

migrate: ## Migrationen ausführen
	$(CONSOLE) doctrine:migrations:migrate --no-interaction --allow-no-migration

migration: ## Neue Migration aus den Entity-Änderungen erzeugen
	$(CONSOLE) make:migration

db-shell: ## MySQL-Konsole der lokalen DB
	$(COMPOSE) exec database mysql -uapp -papp phpbackend

db-pull-live: ## Lokale DB mit dem Stand der Live-DB (LXC 104) überschreiben
	bash bin/db-pull-live.sh $(ARGS)

## ---------- Qualität ----------

cache-clear: ## Symfony-Cache leeren
	$(CONSOLE) cache:clear

test-db: ## Test-DB anlegen (falls nötig) und migrieren
	$(CONSOLE) doctrine:database:create --env=test --if-not-exists
	$(CONSOLE) doctrine:migrations:migrate --env=test -n --allow-no-migration

test: test-db ## PHPUnit (legt vorher die Test-DB an / migriert sie)
	$(EXEC) php bin/phpunit

phpstan: ## PHPStan
	$(EXEC) vendor/bin/phpstan analyse --memory-limit=1G

## ---------- Test wie live ----------

prod-test: ## prod-Image bauen und gegen die lokale DB starten -> http://localhost:8080
	$(COMPOSE) --profile prod-test up -d --build --wait app-prod
	@echo ""
	@echo "Läuft (prod): http://localhost:8080"

prod-test-down: ## prod-Test stoppen
	$(COMPOSE) --profile prod-test stop app-prod
