# Ein Dockerfile, mehrere Ziele (Targets):
#   dev  -> lokale Entwicklung: Code kommt per Volume rein, Composer + Node/Yarn sind im Container
#   prod -> fertiges Image für den Server: Code, Abhängigkeiten und Assets sind fest eingebaut
# `docker build .` ohne --target baut die letzte Stufe, also prod (so baut es auch GitHub Actions).
# Doku: docs/deployment.md

# ---------- Assets bauen (nur für prod) ----------
FROM node:22-alpine AS assets
WORKDIR /app

# erst nur die Paketdateien kopieren -> Docker kann diese Schicht wiederverwenden,
# solange sich package.json/yarn.lock nicht ändern
COPY package.json yarn.lock ./
RUN corepack enable && yarn install --frozen-lockfile

COPY webpack.config.js postcss.config.js tsconfig.json ./
COPY assets/ assets/
COPY templates/ templates/
COPY src/ src/
RUN yarn build

# ---------- Gemeinsame Basis für dev und prod ----------
FROM dunglas/frankenphp:1-php8.5 AS base
WORKDIR /app

# PHP-Erweiterungen (install-php-extensions ist im FrankenPHP-Image enthalten)
RUN install-php-extensions pdo_mysql intl opcache zip gmp

# Zeitzone für PHP (der Scheduler rechnet sonst in UTC, PHP ignoriert die Variable TZ)
RUN echo "date.timezone=Europe/Berlin" > /usr/local/etc/php/conf.d/timezone.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Caddy (Webserver in FrankenPHP) nur auf Port 80, ohne automatisches HTTPS
ENV SERVER_NAME=:80

# ---------- dev: lokale Entwicklung ----------
FROM base AS dev

# git/unzip für Composer
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

# Node + Yarn aus dem offiziellen Node-Image übernehmen (gleiche Version wie beim prod-Build)
COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/corepack/dist/corepack.js /usr/local/bin/corepack \
    && corepack enable

# Entwicklungs-Einstellungen für PHP (Fehler anzeigen usw.)
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# Corepack soll Yarn ohne Rückfrage herunterladen
# Dateiänderungen von Windows kommen nicht als Ereignis an -> Webpack fragt regelmäßig ab
ENV APP_ENV=dev \
    COREPACK_ENABLE_DOWNLOAD_PROMPT=0 \
    WATCHPACK_POLLING=true

# ---------- prod: Image für den Server ----------
FROM base AS prod

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

ENV APP_ENV=prod

COPY . .
COPY --from=assets /app/public/build public/build
COPY --from=assets /app/node_modules/lucide-static/icons node_modules/lucide-static/icons

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && composer dump-env prod \
    && php bin/console cache:clear \
    && chown -R www-data:www-data var

# Version des Releases, kommt aus GitHub Actions (build-args)
ARG APP_VERSION=dev
ENV APP_VERSION=$APP_VERSION
