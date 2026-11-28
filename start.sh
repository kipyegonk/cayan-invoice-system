#!/bin/sh
set -e

php artisan migrate --force
php artisan config:cache

# Apache runs as www-data, so it must own the folders Laravel writes to
chown -R www-data:www-data storage bootstrap/cache

# 5-minute invoice sync, run as www-data so log files stay writable
su -s /bin/sh www-data -c "php artisan schedule:work" &

exec apache2-foreground
