# Stage 1: Build frontend assets (Vite / Tailwind / Filament)
FROM node:22-alpine AS frontend
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY resources ./resources
COPY public ./public
COPY vite.config.* ./
RUN npm run build

# Stage 2: Production PHP + Caddy runtime (FrankenPHP)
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

# Install Composer and production PHP dependencies
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist

# Copy application code and compiled frontend assets
COPY . .
COPY --from=frontend /app/public/build ./public/build

# Run post-autoload scripts and set storage permissions
RUN composer dump-autoload --optimize --no-dev && \
    chown -R www-data:www-data /app/storage /app/bootstrap/cache

# Serve HTTP on port 80 inside the container (Blitz.cloud handles external HTTPS)
ENV SERVER_NAME=:80
ENV APP_ENV=production
ENV APP_DEBUG=false

EXPOSE 80

CMD ["sh", "-c", "php artisan config:cache && php artisan route:cache && php artisan view:cache && frankenphp run --config /etc/frankenphp/Caddyfile"]