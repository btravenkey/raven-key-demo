SHELL := /bin/bash

DEV_ENV_FILE ?= .env.dev
DEV_COMPOSE_FILE := $(CURDIR)/docker/docker-compose.dev.yml
DEV_COMPOSE_CMD = docker compose --env-file $(abspath $(DEV_ENV_FILE)) -f $(DEV_COMPOSE_FILE) --project-directory $(CURDIR)

.PHONY: local-init dev-up dev-down dev-logs dev-ps dev-reset dev-rebuild dev-verify dev-verify-links dev-verify-profile dev-verify-full demo-bootstrap demo-verify verify-public-boundaries verify-quality test-compose

local-init:
	@if [ ! -f "$(DEV_ENV_FILE)" ]; then cp .env.dev.example "$(DEV_ENV_FILE)"; fi

dev-up:
	mkdir -p wordpress/plugins wordpress/themes wordpress/uploads omeka/modules omeka/themes omeka/files omeka/config
	$(DEV_COMPOSE_CMD) up -d

dev-down:
	$(DEV_COMPOSE_CMD) down

dev-logs:
	$(DEV_COMPOSE_CMD) logs -f --tail=200

dev-ps:
	$(DEV_COMPOSE_CMD) ps

dev-reset:
	$(DEV_COMPOSE_CMD) down -v --remove-orphans

dev-rebuild:
	$(DEV_COMPOSE_CMD) build --no-cache wordpress omeka

dev-verify:
	./scripts/verify-dev-refresh.sh --env-file $(DEV_ENV_FILE)

dev-verify-links:
	./scripts/verify-no-external-ravenkey-links.sh --env-file $(DEV_ENV_FILE)

dev-verify-profile:
	./scripts/verify-deployment-profile.sh --env-file $(DEV_ENV_FILE)

dev-verify-full:
	./scripts/verify-full-e2e-regression.sh --env-file $(DEV_ENV_FILE)

demo-bootstrap:
	./scripts/bootstrap-local-demo.sh --env-file $(DEV_ENV_FILE) --yes

demo-verify:
	./scripts/verify-full-e2e-regression.sh --env-file $(DEV_ENV_FILE)

verify-public-boundaries:
	./scripts/verify-public-boundaries.sh

verify-quality:
	./scripts/verify-quality-pipeline.sh

test-compose:
	$(DEV_COMPOSE_CMD) config >/dev/null
