#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"
workspace="$(mktemp -d)"
project="saldo-stage-$$"
export STAGING_TLS_DIR="$workspace"
export STAGING_APP_KEY="base64:$(openssl rand -base64 32)"
export STAGING_DB=saldo_staging

compose() { docker compose --project-name "$project" --file compose.yml "$@"; }

cleanup() {
    status=$?
    trap - EXIT
    if (( status != 0 )); then
        compose logs --no-color --tail 80 app proxy mysql >&2 || true
    fi
    compose down --volumes --remove-orphans >/dev/null 2>&1 || true
    rm -rf -- "$workspace"
    exit "$status"
}
trap cleanup EXIT

openssl req -x509 -nodes -newkey rsa:2048 -days 1 \
    -subj '/CN=127.0.0.1' -addext 'subjectAltName=IP:127.0.0.1' \
    -keyout "$workspace/key.pem" -out "$workspace/cert.pem" >/dev/null 2>&1

compose up --build --detach
python3 -B smoke.py "$workspace/cert.pem" source

compose exec -T -e MYSQL_PWD=fixture-root-only mysql \
    mysqldump -uroot --single-transaction --no-tablespaces --set-gtid-purged=OFF saldo_staging \
    > "$workspace/fixture.sql"
test -s "$workspace/fixture.sql"
compose exec -T -e MYSQL_PWD=fixture-root-only mysql mysql -uroot -e \
    "CREATE DATABASE saldo_restored CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     GRANT ALL ON saldo_restored.* TO 'saldo_test'@'%';"
compose exec -T -e MYSQL_PWD=fixture-root-only mysql mysql -uroot saldo_restored \
    < "$workspace/fixture.sql"

export STAGING_DB=saldo_restored
compose up --detach --no-deps --force-recreate app
compose restart proxy
python3 -B smoke.py "$workspace/cert.pem" restored
