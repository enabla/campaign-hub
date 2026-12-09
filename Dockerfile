# Stage 1: Base PHP + FrankenPHP runtime with required extensions (including intl)
FROM dunglas/frankenphp:1-php8.4-alpine AS php-base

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

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" && \
    printf "memory_limit=192M\nupload_max_filesize=20M\npost_max_size=22M\nopcache.enable=1\nopcache.memory_consumption=64\nopcache.validate_timestamps=0\n" > "$PHP_INI_DIR/conf.d/99-low-memory.ini"

WORKDIR /app

# Stage 2: Install PHP dependencies with ext-intl available
FROM php-base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --no-autoloader
COPY . .
RUN composer dump-autoload --optimize --no-dev

# Stage 3: Build frontend assets (Vite / Tailwind / Filament) with vendor available
FROM node:22-alpine AS frontend
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# Stage 4: Final production image
FROM php-base AS runtime

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build

RUN mkdir -p /app/storage /app/bootstrap/cache /app/public/uploads && \
    php artisan filament:assets && \
    chown -R www-data:www-data /app/storage /app/bootstrap/cache /app/public/uploads /app/public/js/filament /app/public/fonts/filament

VOLUME ["/app/public/uploads"]

ENV SERVER_NAME=:80
ENV APP_ENV=production
ENV APP_DEBUG=false

EXPOSE 80

CMD ["sh", "-c", "\
mkdir -p /app/public/uploads && \
if [ -d /app/resources/seed-uploads ]; then \
  cd /app/resources/seed-uploads && \
  find . -type f | while IFS= read -r rel; do \
    src=\"/app/resources/seed-uploads/${rel#./}\"; \
    dst=\"/app/public/uploads/${rel#./}\"; \
    if [ ! -e \"$dst\" ]; then \
      mkdir -p \"$(dirname \"$dst\")\" && \
      cp \"$src\" \"$dst\"; \
    fi; \
  done; \
  cd /app; \
fi && \
chown -R www-data:www-data /app/storage /app/bootstrap/cache /app/public/uploads && \
php artisan config:clear && \
php artisan config:cache && \
exec frankenphp run --config /etc/caddy/Caddyfile \
"]