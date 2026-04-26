SHELL := /bin/bash

DEV_ENV_FILE ?= .env.dev
STAGING_ENV_FILE ?= .env.staging
PROD_ENV_FILE ?= .env.prod
TAG ?=

.PHONY: dev-up dev-down dev-logs dev-ps dev-reset dev-rebuild dev-verify dev-sync-omeka-files demo-bootstrap demo-verify test-compose build deploy-staging deploy-prod promote

dev-up:
	mkdir -p wordpress/plugins wordpress/themes wordpress/uploads omeka/modules omeka/themes omeka/files omeka/config
	docker compose --env-file $(DEV_ENV_FILE) -f docker/docker-compose.dev.yml up -d

dev-down:
	docker compose --env-file $(DEV_ENV_FILE) -f docker/docker-compose.dev.yml down

dev-logs:
	docker compose --env-file $(DEV_ENV_FILE) -f docker/docker-compose.dev.yml logs -f --tail=200

dev-ps:
	docker compose --env-file $(DEV_ENV_FILE) -f docker/docker-compose.dev.yml ps

dev-reset:
	docker compose --env-file $(DEV_ENV_FILE) -f docker/docker-compose.dev.yml down -v --remove-orphans

dev-rebuild:
	docker compose --env-file $(DEV_ENV_FILE) -f docker/docker-compose.dev.yml build --no-cache wordpress omeka

dev-verify:
	./scripts/verify-dev-refresh.sh --env-file $(DEV_ENV_FILE)

dev-sync-omeka-files:
	@if [ -z "$(OMEKA_FILES_SRC)" ]; then echo "OMEKA_FILES_SRC is required. Example: make dev-sync-omeka-files OMEKA_FILES_SRC=/path/to/omeka-files.tar.gz"; exit 1; fi
	./scripts/sync-omeka-files-from-backup.sh --env-file $(DEV_ENV_FILE) --omeka-files $(OMEKA_FILES_SRC) --yes

demo-bootstrap:
	./scripts/bootstrap-local-demo.sh --env-file $(DEV_ENV_FILE) --yes

demo-verify:
	./scripts/verify-dev-refresh.sh --env-file $(DEV_ENV_FILE)
	RAVENKEY_ENV_FILE=$(DEV_ENV_FILE) npm run test:e2e

test-compose:
	docker compose --env-file $(DEV_ENV_FILE) -f docker/docker-compose.dev.yml config >/dev/null
	docker compose --env-file $(STAGING_ENV_FILE) -f docker/docker-compose.staging.yml config >/dev/null
	docker compose --env-file $(PROD_ENV_FILE) -f docker/docker-compose.prod.yml config >/dev/null

build:
	@if [ -z "$(TAG)" ]; then echo "TAG is required. Example: make build TAG=v1.2.3"; exit 1; fi
	./scripts/build.sh --env-file $(PROD_ENV_FILE) --tag $(TAG)

deploy-staging:
	@if [ -z "$(TAG)" ]; then echo "TAG is required. Example: make deploy-staging TAG=v1.2.3"; exit 1; fi
	./scripts/deploy.sh staging $(TAG) --env-file $(STAGING_ENV_FILE)

deploy-prod:
	@if [ -z "$(TAG)" ]; then echo "TAG is required. Example: make deploy-prod TAG=v1.2.3"; exit 1; fi
	./scripts/deploy.sh prod $(TAG) --env-file $(PROD_ENV_FILE)

promote:
	@if [ -z "$(TAG)" ]; then echo "TAG is required. Example: make promote TAG=v1.2.3"; exit 1; fi
	./scripts/deploy.sh staging $(TAG) --env-file $(STAGING_ENV_FILE)
	@echo "Run validation checks against staging before promoting to prod."
	./scripts/deploy.sh prod $(TAG) --env-file $(PROD_ENV_FILE)
