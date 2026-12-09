#!/bin/sh
set -e

cd /app

# APP_KEY: берётся из окружения, иначе генерируется один раз и хранится в томе storage,
# общем для приложения и воркера очереди. Так проект запускается без ручной настройки .env.
if [ -z "$APP_KEY" ]; then
    KEY_FILE=storage/app/.app_key
    if [ ! -s "$KEY_FILE" ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEY_FILE"
    fi
    APP_KEY="$(cat "$KEY_FILE")"
    export APP_KEY
fi

# Подготовку выполняет только веб-контейнер (CONTAINER_ROLE=app). Воркер очереди перезапускается
# каждый час (--max-time) и не должен пересобирать кэш шаблонов в общем томе, пока сайт отвечает.
if [ "${CONTAINER_ROLE:-app}" = "app" ]; then
    php artisan migrate --force
    php artisan demo:seed-if-empty

    # Кэш маршрутов и шаблонов. Кэш конфигурации не включаем намеренно:
    # с ним php artisan test внутри контейнера прочитал бы настройки рабочей базы.
    php artisan route:cache
    php artisan view:cache
fi

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

exec "$@"
