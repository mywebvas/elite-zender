# syntax=docker/dockerfile:1.7

###############################################################################
# EliteSender production image
#
# Multi-stage on purpose. The previous single-stage build installed the Node 20
# toolchain *into the runtime image* (hundreds of MB of build tooling shipped
# to production), ran `artisan migrate` at build time (a build must never touch
# a database — it bakes whatever schema the builder could reach and makes the
# image un-rebuildable offline), and hardcoded DB_CONNECTION=sqlite +
# CACHE_STORE=array, silently contradicting the documented PostgreSQL 17 +
# Redis 7 topology.
###############################################################################

# ---------------------------------------------------------------------------
# Stage 1 — PHP dependencies
# ---------------------------------------------------------------------------
# Built before the assets stage on purpose: Tailwind has to scan Laravel's
# own pagination Blade views, which only exist inside vendor/.
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

# `spiral/roadrunner-worker` (pulled in by Octane) declares ext-sockets, and this
# image's PHP does not build it, so `composer install` aborted with
# `requires ext-sockets * -> it is missing from your system` — the production
# image stopped building, and CI's image job had been red with it.
#
# The requirement is waived deliberately rather than compiled in: the runtime
# stage below is FPM + Nginx, which never loads the RoadRunner driver, so the
# extension has no consumer in this topology — and building it here would first
# need linux-headers on an Alpine builder to compile an extension nothing loads.
# If the runtime is ever switched to RoadRunner or the Swoole/Octane driver, this
# waiver must be replaced by the extension itself.
#
# --no-scripts: package discovery needs the full source tree, which is not
# copied yet. It runs in the final stage instead.
RUN --mount=type=cache,target=/tmp/composer-cache \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    composer install \
        --no-dev \
        --no-scripts \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
        --ignore-platform-req=ext-sockets

# ---------------------------------------------------------------------------
# Stage 2 — front-end assets
# ---------------------------------------------------------------------------
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN --mount=type=cache,target=/root/.npm \
    npm ci --no-audit --no-fund

COPY vite.config.js tailwind.config.js* postcss.config.js* ./
COPY resources ./resources

# resources/css/app.css declares this path as a Tailwind @source. Without it
# the pagination controls shipped to production had no rounded ends, no
# borders and no spacing: the classes only exist in Laravel's own Blade view,
# the stage could not see them, and Tailwind tree-shook them away in silence.
COPY --from=vendor \
    /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views \
    ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

# Set to 1 for an air-gapped build; the UI falls back to the system font
# stack declared in resources/css/app.css.
ARG VITE_DISABLE_REMOTE_FONTS=0
ENV VITE_DISABLE_REMOTE_FONTS=${VITE_DISABLE_REMOTE_FONTS}

RUN npm run build

# Fail the build rather than ship a stylesheet with holes in it. These two
# classes come only from the vendored pagination view, so their absence means
# the @source above stopped resolving.
RUN for class in rounded-l-md rounded-r-md; do \
        grep -qr "$class" public/build/assets/*.css \
            || { echo "Tailwind output is missing .$class — check the @source paths in resources/css/app.css"; exit 1; }; \
    done

# ---------------------------------------------------------------------------
# Stage 3 — runtime
# ---------------------------------------------------------------------------
FROM serversideup/php:8.4-fpm-nginx AS runtime

# Only non-secret, non-topology defaults belong in the image. Connection
# strings are injected by the platform at run time.
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=warning \
    PHP_OPCACHE_ENABLE=1 \
    SSL_MODE=off

WORKDIR /var/www/html

USER root
# Listed one per line on purpose. `/bin/sh` in this image is dash, which does not
# expand braces: the previous `storage/framework/{cache,sessions,views}` form
# created a single literal directory with that name and none of the three, so the
# production image had no writable compiled-views, sessions or cache directory at
# all. It surfaced as `view:cache` failing at build time with "View path not
# found" — the runtime consequence would have been worse, and it is invisible in
# development, where the real directories already exist.
RUN install -d -o www-data -g www-data \
        /var/www/html/storage/framework/cache \
        /var/www/html/storage/framework/sessions \
        /var/www/html/storage/framework/views \
        /var/www/html/storage/logs \
        /var/www/html/bootstrap/cache
USER www-data

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

# Now that the full tree is present, finish Composer's post-install work
# (package discovery) and warm the framework caches. Config is deliberately
# NOT cached here: `config:cache` freezes env() at build time, and every
# credential arrives at run time.
#
# A key is generated for this step alone, because some provider resolves the
# encrypter during boot and every command below boots the application —
# otherwise the build aborts at `package:discover` with "No application
# encryption key has been specified." Two traps worth recording:
#
#   * `php artisan key:generate --show` cannot be used here. It boots the same
#     application that is failing, so it dies with the very error it is meant to
#     avoid — the key has to come from plain PHP, before any framework boots.
#   * the key must be `export`ed, not prefixed to the first command: in
#     `VAR=x cmd1 && cmd2` the assignment binds to cmd1 only, leaving every
#     command after it without a key.
#
# Nothing bakes it: cached routes, views and events hold no secrets, and the
# platform injects the real APP_KEY at run time.
RUN export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')" \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && php artisan package:discover --ansi \
    && php artisan event:cache \
    && php artisan route:cache \
    && php artisan view:cache

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl --fail --silent http://127.0.0.1:8080/up || exit 1
