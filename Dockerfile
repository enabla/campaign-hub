# Stage 1: Install PHP dependencies (needed before Vite/Tailwind/Filament asset build)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --no-autoloader
COPY . .
RUN composer dump-autoload --optimize --no-dev

# Stage 2: Build frontend assets (Vite / Tailwind / Filament) with vendor available
FROM node:22-alpine AS frontend
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# Stage 3: Production PHP + Caddy runtime (FrankenPHP)
FROM dunglas/frankenphp:1-php8.4-alpine

# Install PHP extensions required by Laravel, Filament, Livewire, and MariaDB
RUN install-php-extensions \
    pdo_mysql \
    mbstring \
    xml \
    curl \
    zip \
    intl \
    bcmath \
    gd \
    opcache

# Use production PHP settings and cap memory for a 512 MB container
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" && \
    printf "memory_limit=192M\nupload_max_filesize=20M\npost_max_size=22M\nopcache.enable=1\nopcache.memory_consumption=64\nopcache.validate_timestamps=0\n" > "$PHP_INI_DIR/conf.d/99-low-memory.ini"

WORKDIR /app

# Copy application code, installed vendor packages, and compiled frontend assets
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build

# Ensure writable/kept directories exist and belong to www-data
RUN mkdir -p /app/storage /app/bootstrap/cache /app/public/uploads && \
    chown -R www-data:www-data /app/storage /app/bootstrap/cache /app/public/uploads

VOLUME ["/app/public/uploads"]

# Serve HTTP on port 80 inside the container (Blitz.cloud handles external HTTPS)
ENV SERVER_NAME=:80
ENV APP_ENV=production
ENV APP_DEBUG=false

EXPOSE 80

CMD ["sh", "-c", "php artisan config:cache && php artisan route:cache && php artisan view:cache && frankenphp run --config /etc/frankenphp/Caddyfile"]