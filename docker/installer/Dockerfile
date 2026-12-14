FROM php:8.5.13-cli-trixie
RUN apt-get update \
    && apt-get install -y --no-install-recommends default-mysql-client git unzip \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer/composer:2.11.4 /usr/bin/composer /usr/bin/composer
