<!--
Copyright (c) 2026 RavenKey LLC. All rights reserved.
Use of this source code is governed by the Business Source License 1.1
included in the LICENSE file at the root of this repository.
Author: RavenKey LLC
-->
# Server Cron Runner

## Purpose

RavenKey uses a real server-side cron runner for scheduled WordPress work and Village Intelligence Harvester packets.

The runner executes:

```sh
wp cron event run --due-now
wp ravenkey harvester run-queue --limit=3
```

This keeps packet processing independent of public traffic.

## Local Docker Runner

The dev compose file includes `wordpress_cron`. Start it with:

```sh
make dev-up
```

Useful environment values:

```sh
RAVENKEY_CRON_INTERVAL_SECONDS=300
RAVENKEY_HARVESTER_QUEUE_LIMIT=3
```

## One-Shot Host Runner

For a host-level cron entry that talks to the running WordPress container:

```sh
/Users/btaylor/DOCKER/ravenkey-stack/ravenkey-platform/scripts/run-wordpress-cron.sh
```

Example crontab:

```cron
*/5 * * * * cd /Users/btaylor/DOCKER/ravenkey-stack/ravenkey-platform && scripts/run-wordpress-cron.sh >> var/log/ravenkey-cron.log 2>&1
```

## Production Shape

On a production VM, run the equivalent every five minutes:

```sh
wp cron event run --due-now --path=/var/www/html
wp ravenkey harvester run-queue --limit=3 --path=/var/www/html
```

Recommended production settings:

- define `DISABLE_WP_CRON` as `true`
- run server cron every five minutes
- keep `RAVENKEY_HARVESTER_QUEUE_LIMIT` small
- alert on repeated `failed` packets
- inspect packet audit logs before publishing or importing content
