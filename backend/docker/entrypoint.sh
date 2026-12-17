#!/bin/sh
set -e
# Render indique le port à écouter dans la variable PORT (10000 par défaut)
PORT="${PORT:-10000}"
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/\*:__PORT__/*:${PORT}/" /etc/apache2/sites-available/000-default.conf
mkdir -p /var/www/html/storage/voices && chown -R www-data:www-data /var/www/html/storage
exec apache2-foreground
