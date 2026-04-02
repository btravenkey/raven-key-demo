FROM wordpress:6.6-php8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
       curl \
       less \
       mariadb-client \
       unzip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
