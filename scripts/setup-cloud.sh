#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."
export AGI_UID="$(id -u)" AGI_GID="$(id -g)"

if [[ ! -e .env ]]; then
    umask 077
    database_password="$(openssl rand -hex 24)"
    sed "s/^DB_PASSWORD=$/DB_PASSWORD=$database_password/" .env.example > .env
    umask 022
fi

# Use the host's trust store when the Cloud proxy supplies a trusted CA.
composer_options=()
if [[ -r /etc/ssl/certs/ca-certificates.crt ]]; then
    composer_options+=(
        -v /etc/ssl/certs/ca-certificates.crt:/etc/ssl/certs/host-ca.pem:ro
        -e COMPOSER_CAFILE=/etc/ssl/certs/host-ca.pem
    )
fi

docker run --rm --user "$AGI_UID:$AGI_GID" -e COMPOSER_HOME=/tmp/composer \
    "${composer_options[@]}" -v "$PWD:/app" -w /app composer:2 \
    composer install --no-interaction --prefer-dist
npm ci
npm run build
docker compose build app

if grep -Fxq 'APP_KEY=' .env; then
    docker compose run --rm --no-deps app php artisan key:generate --force
fi

docker compose up -d --wait mysql
docker compose run --rm --no-deps app php artisan migrate --force
if grep -Eq '^AGI_DEMO_PASSWORD=.+' .env; then
    docker compose run --rm --no-deps app php artisan db:seed --force
fi
