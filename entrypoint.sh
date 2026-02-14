#!/bin/sh
set -e

if [ ! -f "/var/www/html/.env" ]; then
  echo "WARN: .env not found. Create /var/www/html/.env before running in production." >&2
fi

if [ "${DB_CONNECTION}" = "sqlite" ] && [ -n "${DB_DATABASE}" ]; then
  db_dir=$(dirname "${DB_DATABASE}")
  mkdir -p "${db_dir}"
  if [ ! -f "${DB_DATABASE}" ]; then
    touch "${DB_DATABASE}"
  fi
  chown -R www-data:www-data "${db_dir}"
fi

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

if [ "${MIGRATE_ON_START}" = "true" ]; then
  php artisan migrate --force
fi

exec /usr/bin/supervisord -c /etc/supervisord.conf
