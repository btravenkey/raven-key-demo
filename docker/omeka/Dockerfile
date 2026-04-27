# Copyright (c) 2026 RavenKey. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey Engineering Team
FROM php:8.2-apache

ARG OMEKA_VERSION=4.1.1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
       git \
       curl \
       unzip \
       libzip-dev \
       libicu-dev \
       libonig-dev \
       libxml2-dev \
       libfreetype6-dev \
       libjpeg62-turbo-dev \
       libpng-dev \
       imagemagick \
       default-mysql-client \
       ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_mysql intl mbstring xml zip gd \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

RUN curl -fsSL -o /tmp/omeka-s.zip \
      "https://github.com/omeka/omeka-s/releases/download/v${OMEKA_VERSION}/omeka-s-${OMEKA_VERSION}.zip" \
    && unzip /tmp/omeka-s.zip -d /tmp \
    && rm -rf /var/www/html/* \
    && cp -a /tmp/omeka-s/. /var/www/html/ \
    && mkdir -p /var/www/html/files \
    && chown -R www-data:www-data /var/www/html \
    && rm -rf /tmp/omeka-s /tmp/omeka-s.zip

COPY omeka/themes/ /opt/ravenkey/omeka-bundled-themes/
COPY omeka/themes/ /var/www/html/themes/
COPY omeka/modules/ /opt/ravenkey/omeka-bundled-modules/
COPY omeka/modules/ /var/www/html/modules/
COPY docker/omeka/reconcile-site.php /usr/local/bin/omeka-reconcile-site.php
COPY docker/omeka/reconcile-modules.php /usr/local/bin/omeka-reconcile-modules.php

RUN chown -R www-data:www-data /var/www/html/themes /opt/ravenkey/omeka-bundled-themes /var/www/html/modules /opt/ravenkey/omeka-bundled-modules \
    && chmod +x /usr/local/bin/omeka-reconcile-site.php /usr/local/bin/omeka-reconcile-modules.php

COPY docker/omeka/entrypoint.sh /usr/local/bin/omeka-entrypoint.sh

RUN chmod +x /usr/local/bin/omeka-entrypoint.sh

WORKDIR /var/www/html

ENTRYPOINT ["omeka-entrypoint.sh"]
CMD ["apache2-foreground"]
