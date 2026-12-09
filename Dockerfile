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
RUN composer dump-autoload --optimize --no-dev && \
    php artisan filament:assets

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
COPY --from=vendor /app/public/js/filament ./public/js/filament
COPY --from=vendor /app/public/fonts/filament ./public/fonts/filament
COPY --from=frontend /app/public/build ./public/build

RUN mkdir -p /app/storage /app/bootstrap/cache /app/public/uploads && \
    chown -R www-data:www-data /app/storage /app/bootstrap/cache /app/public/uploads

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
```[cite: 2, 3]

*(Note: If `php artisan filament:assets` in Stage 2 needs an `APP_KEY` or database connection during build, you can instead run `php artisan filament:assets` in Stage 4 right after `COPY --from=vendor /app/vendor ./vendor`—just make sure `public/js/filament` and `public/fonts/filament` are `chown`ed to `www-data:www-data`.)*

### Steps to Apply and Verify

<Steps>
  <Step subtitle="Git Bash" title="Save `Dockerfile`, Commit, and Push to `main`">
    Update `Dockerfile` in `~/Desktop/campaign-hub2`, then run:
    ```bash
    git add Dockerfile
    git commit -m "Publish Filament assets during Docker build"
    git push origin main
    ```
    *Verification:* `git status` is clean and your commit is pushed to `origin/main`[cite: 2, 3].
  </Step>
  <Step subtitle="Blitz.cloud" title="Rebuild and Redeploy Campaign Hub">
    Trigger a new build/deployment on **Campaign hub** in Blitz.cloud so the new image builds with `/app/public/js/filament` and `/app/public/fonts/filament`[cite: 2, 3].
    *Verification:* The build completes without `filament:assets` errors and the container starts cleanly.
  </Step>
  <Step subtitle="Browser Check" title="Hard-Refresh `/admin` and Check Console & Login Button">
    Open `[https://campaign-hub.enabler.prod.page/admin](https://campaign-hub.enabler.prod.page/admin)` and press `Ctrl + Shift + R` (hard reload).
    *Verification:* The `/js/filament/...` and `/fonts/filament/...` `404`s and `Alpine Expression Error` messages are gone, and the **Sign in** button stays visible and clickable.
  </Step>
</Steps>

If `php artisan filament:assets` throws any error during `docker build`, paste the build log here and we'll adjust where it runs.