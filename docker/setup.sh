#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
if [ ! -e .env ]; then
  if [ "${1:-}" = production ]; then
    : "${APP_URL:?Set APP_URL to the public HTTPS address}"
  fi
  sed "s/^DB_PASSWORD=.*/DB_PASSWORD=$(openssl rand -hex 24)/;s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env.example > .env
  if [ "${1:-}" = production ]; then
    sed -i '/^APP_URL=/d; s/^APP_ENV=local$/APP_ENV=production/' .env
    printf 'APP_URL=%s\nSESSION_SECURE_COOKIE=true\n' "$APP_URL" >> .env
  fi
fi
if [ "${PREBUILT:-0}" != 1 ]; then
  docker compose build php
  docker compose run --rm assets
fi
docker compose up -d --wait db redis
run() { docker compose run --no-deps --rm php "$@"; }
flags=''
if [ "${1:-}" = production ]; then
  flags='--no-dev'
fi
run composer install --no-interaction --prefer-dist --optimize-autoloader $flags
run sh -c 'chown -R www-data:www-data storage bootstrap/cache && chmod -R ug+rwX storage bootstrap/cache && chgrp www-data .env && chmod 640 .env'
docker compose run --no-deps --rm -u www-data php php artisan migrate --seed --force
docker compose up -d --no-build --force-recreate --no-deps php worker nginx
