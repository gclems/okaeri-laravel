# syntax=docker/dockerfile:1

# ============================================================
# Base PHP / FrankenPHP
# ============================================================

FROM ghcr.io/gclems/okaeri-laravel-base:php8.5 AS base

WORKDIR /app


# ============================================================
# Composer dependencies - development
# ============================================================

FROM base AS vendor-dev

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts


# ============================================================
# Frontend build
# ============================================================

FROM vendor-dev AS frontend

# Vite bakes VITE_* values into the compiled JS at build time, not at
# container runtime — so they can't come from the server's .env file.
ARG VITE_REVERB_APP_KEY
ARG VITE_REVERB_HOST
ARG VITE_REVERB_PORT
ARG VITE_REVERB_SCHEME

ENV VITE_REVERB_APP_KEY=${VITE_REVERB_APP_KEY} \
    VITE_REVERB_HOST=${VITE_REVERB_HOST} \
    VITE_REVERB_PORT=${VITE_REVERB_PORT} \
    VITE_REVERB_SCHEME=${VITE_REVERB_SCHEME}

# Node 26 uniquement pour le build
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
    && curl -fsSL https://deb.nodesource.com/setup_26.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY . .

RUN php artisan package:discover --ansi

RUN node --version
RUN npm --version

RUN npm ci

RUN npm run build


# ============================================================
# Composer dependencies - production
# ============================================================

FROM base AS vendor-prod

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts


# ============================================================
# Production
# ============================================================

FROM base AS production

ENV APP_ENV=production \
    APP_DEBUG=false \
    SERVER_NAME=:80

COPY --from=vendor-prod /app/vendor ./vendor

COPY . .

COPY --from=frontend /app/public/build ./public/build

RUN mkdir -p \
    storage/app \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R www-data:www-data \
        storage \
        bootstrap/cache

# Boots the application with the production dependencies only: a provider that
# needs a require-dev package fails the build here instead of crashing in production.
# The configuration is not cached, as it depends on the server's environment.
RUN php artisan package:discover --ansi \
    && php artisan event:cache \
    && php artisan route:cache \
    && php artisan view:cache

COPY Caddyfile /etc/frankenphp/Caddyfile

EXPOSE 80

# The healthcheck inherited from FrankenPHP only queries Caddy, and stays healthy
# when Laravel cannot boot. Non-HTTP services must define their own.
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --start-interval=2s \
    CMD curl -fsS -o /dev/null http://localhost/up || exit 1

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
