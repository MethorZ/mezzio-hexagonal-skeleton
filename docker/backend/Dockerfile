# ============================================
# Development Stage - PHP 8.5 FPM + Nginx
# ============================================
FROM php:8.5.13-fpm-trixie AS development

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    nginx \
    supervisor \
    default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install \
    pdo_mysql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    zip

# Install PCOV for code coverage (development only)
RUN pecl install pcov && docker-php-ext-enable pcov
RUN echo "pcov.enabled=1" >> /usr/local/etc/php/conf.d/docker-php-ext-pcov.ini && \
    echo "pcov.directory=/var/www/html" >> /usr/local/etc/php/conf.d/docker-php-ext-pcov.ini

# Configure OPcache for development
RUN { \
    echo 'opcache.enable=1'; \
    echo 'opcache.enable_cli=1'; \
    echo 'opcache.memory_consumption=128'; \
    echo 'opcache.interned_strings_buffer=8'; \
    echo 'opcache.max_accelerated_files=10000'; \
    echo 'opcache.revalidate_freq=0'; \
    echo 'opcache.validate_timestamps=1'; \
    } > /usr/local/etc/php/conf.d/opcache-dev.ini

# Install Composer
COPY --from=composer/composer:2.11.4 /usr/bin/composer /usr/bin/composer

# Configure Nginx
COPY docker/backend/nginx.conf /etc/nginx/sites-available/default
COPY docker/backend/nginx-security-headers.conf /etc/nginx/snippets/security-headers.conf
RUN rm -f /etc/nginx/sites-enabled/default && \
    ln -s /etc/nginx/sites-available/default /etc/nginx/sites-enabled/default

# Configure PHP-FPM
RUN sed -i 's/listen = 127.0.0.1:9000/listen = 9000/g' /usr/local/etc/php-fpm.d/www.conf && \
    sed -i 's/;catch_workers_output = yes/catch_workers_output = yes/g' /usr/local/etc/php-fpm.d/www.conf

# PHP configuration for development
COPY docker/backend/php-dev.ini /usr/local/etc/php/conf.d/custom.ini

# Set working directory
WORKDIR /var/www/html

# Supervisor configuration
COPY docker/backend/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Start script
COPY docker/backend/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh

# Expose port 80
EXPOSE 80

CMD ["/usr/local/bin/start.sh"]

# ============================================
# Production Base - runtime packages and PHP extensions,
# shared by the dependency build and the runtime image
# ============================================
FROM php:8.5.13-fpm-trixie AS production-base

# Install system dependencies (minimal for production)
# default-mysql-client: start.sh waits for the database before starting PHP-FPM
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    nginx \
    supervisor \
    default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install \
    pdo_mysql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    zip

# ============================================
# Production Dependencies - Composer runs only here,
# the runtime image contains no Composer
# ============================================
FROM production-base AS production-vendor

ENV COMPOSER_ALLOW_SUPERUSER=1
COPY --from=composer/composer:2.11.4 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Build context is the project root, see .dockerignore
COPY backend /app

RUN composer install --no-dev --optimize-autoloader --no-interaction

# ============================================
# Production Stage - PHP 8.5 FPM + Nginx, runs as www-data
# ============================================
FROM production-base AS production

# Production by default, also when the image runs without docker-compose.prod.yml
ENV APP_ENV=production

# Configure OPcache for production
RUN { \
    echo 'opcache.enable=1'; \
    echo 'opcache.enable_cli=1'; \
    echo 'opcache.memory_consumption=256'; \
    echo 'opcache.interned_strings_buffer=16'; \
    echo 'opcache.max_accelerated_files=20000'; \
    echo 'opcache.revalidate_freq=60'; \
    echo 'opcache.validate_timestamps=0'; \
    echo 'session.upload_progress.enabled=0'; \
    echo 'fatal_error_backtraces=0'; \
    } > /usr/local/etc/php/conf.d/opcache-prod.ini

# Configure Nginx (Production with restricted CORS). Nginx runs as www-data: no user
# directive, pid and temporary files under /tmp, port 8080 instead of 80.
COPY docker/backend/nginx-prod.conf /etc/nginx/sites-available/default
COPY docker/backend/nginx-security-headers.conf /etc/nginx/snippets/security-headers.conf
COPY docker/backend/nginx-unprivileged.conf /etc/nginx/conf.d/unprivileged.conf
RUN rm -f /etc/nginx/sites-enabled/default && \
    ln -s /etc/nginx/sites-available/default /etc/nginx/sites-enabled/default && \
    sed -i -e '/^user /d' -e 's|^pid .*|pid /tmp/nginx.pid;|' /etc/nginx/nginx.conf && \
    grep -q '^pid /tmp/nginx.pid;$' /etc/nginx/nginx.conf

# Configure PHP-FPM: listen on the loopback interface only (docker.conf of the base
# image listens on all interfaces), nginx in the same container is the only client
RUN sed -i 's/^listen = 9000$/listen = 127.0.0.1:9000/' /usr/local/etc/php-fpm.d/docker.conf && \
    grep -q '^listen = 127.0.0.1:9000$' /usr/local/etc/php-fpm.d/docker.conf && \
    ! grep -rq '^listen = 9000$' /usr/local/etc/php-fpm.d && \
    sed -i 's/;catch_workers_output = yes/catch_workers_output = yes/g' /usr/local/etc/php-fpm.d/www.conf

# PHP configuration for production
COPY docker/backend/php-prod.ini /usr/local/etc/php/conf.d/custom.ini

# Set working directory
WORKDIR /var/www/html

# Application code with production dependencies, owned by root: the runtime user can read
# it but not change it. Only data/ and the log directories are writable for www-data.
COPY --from=production-vendor /app /var/www/html
RUN mkdir -p data/cache data/logs /var/log/php && \
    chown -R www-data:www-data data /var/log/php /var/log/nginx && \
    chmod -R 775 data

# Supervisor configuration (runs unprivileged, no user switch)
COPY docker/backend/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
RUN sed -i '/^user=root$/d' /etc/supervisor/conf.d/supervisord.conf && \
    ! grep -q '^user=' /etc/supervisor/conf.d/supervisord.conf

# Start script
COPY docker/backend/start.sh /usr/local/bin/start.sh
RUN chmod 755 /usr/local/bin/start.sh

USER www-data

# Unprivileged port, docker-compose.prod.yml maps BACKEND_PORT to it
EXPOSE 8080

CMD ["/usr/local/bin/start.sh"]
