#!/bin/sh
set -eu
# Keep maintenance commands usable even when serving is not requested.
if [ "${1:-}" = "apache2-foreground" ]; then
    cd /var/www/html
    php -r '$k=getenv("APP_KEY"); if (!str_starts_with($k ?: "", "base64:") || strlen(base64_decode(substr($k, 7), true) ?: "") !== 32) {fwrite(STDERR, "APP_KEY must be a deployment-specific 32-byte base64 key.\n"); exit(1);}'
    # Config and source remain root-owned. Session, upload, view & cache files
    # belong to Apache's worker account. Do not change existing DB or file data.
    install -d -m 0770 -o www-data -g www-data \
      storage/app storage/app/public storage/app/private storage/logs \
      storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
    php artisan migrate --force --no-interaction
    php docker/baseline.php
fi
exec docker-php-entrypoint "$@"
