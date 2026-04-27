# Copyright (c) 2026 RavenKey. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey Engineering Team
ARG WORDPRESS_BASE_IMAGE=wordpress:php8.3-apache
FROM ${WORDPRESS_BASE_IMAGE}

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
       curl \
       less \
       mariadb-client \
       socat \
       unzip \
    && rm -rf /var/lib/apt/lists/*

RUN curl -fsSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o /usr/local/bin/wp \
    && chmod +x /usr/local/bin/wp

WORKDIR /var/www/html

COPY wordpress/plugins/ravenkey-archive-bridge /usr/src/wordpress/wp-content/plugins/ravenkey-archive-bridge
COPY wordpress/wp-content/themes/ravenkey-theme-portal-institutional /usr/src/wordpress/wp-content/themes/ravenkey-theme-portal-institutional
COPY docker/wordpress/ravenkey-start.sh /usr/local/bin/ravenkey-start.sh

RUN find /usr/src/wordpress/wp-content/plugins -mindepth 1 -maxdepth 1 \
      ! -name index.php \
      ! -name ravenkey-archive-bridge \
      -exec rm -rf {} + \
    && find /usr/src/wordpress/wp-content/themes -mindepth 1 -maxdepth 1 \
      ! -name index.php \
      ! -name ravenkey-theme-portal-institutional \
      -exec rm -rf {} + \
    && chmod +x /usr/local/bin/ravenkey-start.sh

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["ravenkey-start.sh"]
