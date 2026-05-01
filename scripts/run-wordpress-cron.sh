#!/usr/bin/env bash
# Copyright (c) 2026 RavenKey LLC. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey LLC
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CONTAINER="${WORDPRESS_CONTAINER:-ravenkey-wordpress-dev}"
WP_PATH="${WORDPRESS_PATH:-/var/www/html}"
HARVESTER_LIMIT="${RAVENKEY_HARVESTER_QUEUE_LIMIT:-3}"

docker exec "$CONTAINER" wp cron event run --due-now --allow-root --path="$WP_PATH"
docker exec "$CONTAINER" wp ravenkey harvester run-queue --limit="$HARVESTER_LIMIT" --allow-root --path="$WP_PATH"

echo "RAVENKEY_WORDPRESS_CRON_RUN_COMPLETE root=$ROOT container=$CONTAINER limit=$HARVESTER_LIMIT"
