#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

mkdir -p \
  storage/app/private \
  storage/app/public \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  bootstrap/cache

if [[ "${1:-}" == "php-fpm" ]]; then
  chown -R www-data:www-data storage bootstrap/cache || true

  # Tunggu DB siap (max ~60 detik)
  if [[ "${DB_CONNECTION:-mysql}" != "sqlite" ]]; then
    echo "Waiting for database..."
    for i in $(seq 1 30); do
      if php -r '
        $c=getenv("DB_CONNECTION") ?: "mysql";
        $h=getenv("DB_HOST") ?: "127.0.0.1";
        $p=getenv("DB_PORT") ?: "3306";
        $d=getenv("DB_DATABASE") ?: "";
        $u=getenv("DB_USERNAME") ?: "";
        $pw=getenv("DB_PASSWORD") ?: "";
        try { new PDO("$c:host=$h;port=$p;dbname=$d", $u, $pw, [PDO::ATTR_TIMEOUT=>2]); exit(0); }
        catch (Throwable $e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); }
      ' >/dev/null 2>&1; then
        echo "Database ready."
        break
      fi
      echo "  retry $i/30..."
      sleep 2
    done
  fi

  php artisan package:discover --ansi --no-interaction >/dev/null 2>&1 || true
  php artisan storage:link --force >/dev/null 2>&1 || true
  php artisan migrate --force --no-interaction
  php artisan optimize:clear >/dev/null 2>&1 || true
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache

  chown -R www-data:www-data storage bootstrap/cache || true
fi

exec "$@"