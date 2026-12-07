#!/usr/bin/env bash
set -euo pipefail

runtime="$(mktemp -d)"
php="${PHP_BINARY:-php}"
pid=""

cleanup() {
    if [[ -n "$pid" ]]; then
        kill "$pid" 2>/dev/null || true
        wait "$pid" 2>/dev/null || true
    fi
    rm -rf -- "$runtime"
}
trap cleanup EXIT
trap 'exit 0' TERM INT

export APP_ENV=testing APP_DEBUG=false APP_URL=http://127.0.0.1:8123
export APP_CONFIG_CACHE="$runtime/config.php" APP_ROUTES_CACHE="$runtime/routes.php"
export APP_KEY="$("$php" -r 'echo "base64:".base64_encode(random_bytes(32));')"
export DB_CONNECTION=sqlite DB_URL= DB_DATABASE="$runtime/browser.sqlite"
export SESSION_DRIVER=database SESSION_SECURE_COOKIE=false SESSION_DOMAIN=
export CACHE_STORE=array QUEUE_CONNECTION=sync MAIL_MAILER=array BCRYPT_ROUNDS=4
touch "$DB_DATABASE"
"$php" artisan migrate --force --no-interaction
cd public
"$php" -S 127.0.0.1:8123 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php &
pid=$!
wait "$pid"
