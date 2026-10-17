#!/bin/sh
set -e

mkdir -p var

# Создаём БД и схему, если их ещё нет (idempotent)
php bin/console doctrine:database:create --if-not-exists --env=prod --no-interaction || true
php bin/console doctrine:schema:update --force --complete --env=prod --no-interaction || true
php bin/console cache:warmup --env=prod --no-interaction || true

# Apache работает от www-data — даём права на var
chown -R www-data:www-data var || true

exec "$@"
