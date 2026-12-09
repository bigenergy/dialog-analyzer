# syntax=docker/dockerfile:1

# 1. PHP-зависимости. Dev-пакеты оставлены: в контейнере запускаются тесты.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --optimize --no-scripts

# 2. Фронтенд. Ziggy подключается из vendor, поэтому vendor копируется и сюда.
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# 3. Приложение: FrankenPHP (Caddy + PHP в одном процессе), без отдельного nginx.
FROM dunglas/frankenphp:1-php8.4 AS app

RUN install-php-extensions pdo_pgsql intl opcache pcntl bcmath zip \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

ENV SERVER_NAME=":80"
WORKDIR /app

COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint

# Конфигурация приходит только из переменных окружения; пустой .env нужен artisan test, который его читает.
RUN chmod +x /usr/local/bin/app-entrypoint \
    && touch .env \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
