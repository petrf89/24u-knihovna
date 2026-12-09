#!/bin/sh
set -e

cd /var/www/html

if [ ! -f vendor/autoload.php ]; then
	echo "[app] Installing Composer dependencies..."
	composer install --no-interaction --no-progress --prefer-dist
fi

mkdir -p temp log
chown -R www-data:www-data temp log

echo "[app] Preparing database..."
su -s /bin/sh www-data -c "php bin/setup.php"

exec docker-php-entrypoint "$@"
