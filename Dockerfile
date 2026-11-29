# ---------- Stufe 1: Assets bauen ----------
FROM node:22-alpine AS assets
WORKDIR /app

# erst nur die Paketdateien kopieren -> Docker kann diese Schicht wiederverwenden,
# solange sich package.json/yarn.lock nicht ändern
COPY package.json yarn.lock ./
RUN corepack enable && yarn install --frozen-lockfile

# Quellen für den Build
COPY webpack.config.js postcss.config.js tsconfig.json ./
COPY assets/ assets/
COPY templates/ templates/
RUN yarn build

# ---------- Stufe 2: PHP-App ----------
FROM dunglas/frankenphp:1-php8.5 AS app
WORKDIR /app

# PHP-Erweiterungen (install-php-extensions ist im FrankenPHP-Image enthalten)
RUN install-php-extensions pdo_mysql intl opcache zip gmp

# Zeitzone für PHP (der Scheduler rechnet sonst in UTC)
RUN echo "date.timezone=Europe/Berlin" > /usr/local/etc/php/conf.d/timezone.ini

# Produktions-Einstellungen für PHP
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APP_ENV=prod
# Caddy (Webserver in FrankenPHP) nur auf Port 80, ohne automatisches HTTPS
ENV SERVER_NAME=:80

COPY . .
COPY --from=assets /app/public/build public/build

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && composer dump-env prod \
    && php bin/console cache:clear \
    && chown -R www-data:www-data var
