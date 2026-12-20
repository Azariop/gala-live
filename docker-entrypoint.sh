#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Adapter Apache au port assigné par Render
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Cache Symfony en production
mkdir -p var/cache var/log
php bin/console cache:clear --env=prod --no-warmup || true
php bin/console cache:warmup --env=prod

# Créer / synchroniser les tables PostgreSQL + comptes par défaut
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration || true
php bin/console doctrine:schema:update --force --no-interaction
php bin/console app:init-gala || true

# Permissions d'écriture pour Apache
chown -R www-data:www-data var

exec apache2-foreground