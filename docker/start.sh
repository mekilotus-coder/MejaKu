#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

PORT_WEB="${PORT:-8080}"
sed -ri "s/Listen [0-9]+/Listen ${PORT_WEB}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT_WEB}>/g" /etc/apache2/sites-available/000-default.conf

if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

if [ -z "${DB_URL:-}" ] && [ -n "${DATABASE_URL:-}" ]; then
    export DB_URL="${DATABASE_URL}"
fi

# Pastikan APP_KEY selalu valid 32-byte untuk AES-256-CBC
APP_KEY_VALID=$(php -r '
$k = getenv("APP_KEY") ?: "";
if ($k === "") {
    echo "base64:" . base64_encode(random_bytes(32));
} elseif (str_starts_with($k, "base64:") && strlen(base64_decode(substr($k, 7), true) ?: "") === 32) {
    echo $k;
} elseif (strlen($k) === 32) {
    echo $k;
} else {
    echo "base64:" . base64_encode(hash("sha256", $k, true));
}
')
export APP_KEY="${APP_KEY_VALID}"

# Jika tidak ada DB eksternal yang dikonfigurasi, pakai SQLite agar tetap bisa jalan
if [ -z "${DB_URL:-}" ] && [ -z "${DB_HOST:-}" ]; then
    export DB_CONNECTION="sqlite"
    export DB_DATABASE="/var/www/html/database/database.sqlite"
    mkdir -p /var/www/html/database
    touch "${DB_DATABASE}"
    chown www-data:www-data "${DB_DATABASE}" /var/www/html/database
fi

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

php artisan config:clear

# Tunggu database siap lalu jalankan migrasi
for i in 1 2 3 4 5; do
    if php artisan migrate --force --no-interaction; then
        break
    fi
    echo "Menunggu database siap (percobaan ${i}/5)..."
    sleep 3
done

# Isi data awal (admin, menu, meja) hanya jika tabel users masih kosong
JUMLAH_USER=$(php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try {
    echo App\Models\User::count();
} catch (Throwable $e) {
    echo 0;
}
')
if [ "${JUMLAH_USER}" = "0" ]; then
    php artisan db:seed --force --no-interaction
fi

php artisan route:cache
php artisan view:cache

exec apache2-foreground
