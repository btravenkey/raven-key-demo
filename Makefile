SHELL := /bin/bash

DEV_ENV_FILE ?= .env.dev

.PHONY: local-init dev-up dev-down dev-logs dev-ps dev-reset dev-rebuild dev-verify dev-verify-links dev-verify-profile dev-verify-full demo-bootstrap demo-verify verify-public-boundaries verify-quality test-compose

local-init:
	@if [ ! -f "$(DEV_ENV_FILE)" ]; then cp .env.dev.example "$(DEV_ENV_FILE)"; fi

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
	docker compose --env-file $(DEV_ENV_FILE) -f docker/docker-compose.dev.yml config >/dev/null
