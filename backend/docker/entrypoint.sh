#!/bin/sh
set -e

# Apenas o container "app" prepara a aplicação; o worker da fila aguarda o healthcheck dele.
if [ "${CONTAINER_ROLE:-app}" = "app" ]; then
    rm -f /tmp/ready

    if [ ! -f vendor/autoload.php ]; then
        echo "> Instalando dependências do Composer..."
        composer install --no-interaction --prefer-dist
    fi

    if [ ! -f .env ]; then
        cp .env.example .env
    fi

    if ! grep -q '^APP_KEY=base64' .env; then
        php artisan key:generate --force
    fi

    echo "> Executando migrations e seeders..."
    php artisan migrate --force
    php artisan db:seed --force

    # O PHP-FPM e o worker rodam como www-data: precisam escrever em storage/ (logs, cache de fontes do PDF).
    mkdir -p storage/fonts
    chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
    chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

    touch /tmp/ready
fi

exec "$@"
