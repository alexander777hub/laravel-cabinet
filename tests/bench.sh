#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
grep -qx CACHE_ORDERS=true .env
grep -qx APP_ENV=local .env
set_cache() {
  # Keep group ownership and permissions on the bind-mounted .env.
  value=$(sed "s/^CACHE_ORDERS=.*/CACHE_ORDERS=$1/" .env)
  printf "%s\n" "$value" > .env
}
trap 'set_cache true' EXIT
for mode in false true; do
  set_cache "$mode"
  echo "CACHE_ORDERS=$mode"
  curl -fsS http://localhost:8089/ >/dev/null
  docker compose run --rm k6 run --quiet /tests/load.js
done
