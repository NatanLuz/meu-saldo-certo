#!/bin/bash
set -euo pipefail

if [[ "${1:-}" == 'apache2-foreground' ]]; then
    : "${APP_KEY:?Configure APP_KEY antes de iniciar o aplicativo.}"
    php artisan config:clear --no-interaction
    php artisan migrate --force --no-interaction
fi

exec "$@"
