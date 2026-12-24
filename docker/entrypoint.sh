#!/usr/bin/env sh
set -eu

cd /var/www/html

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    database

if [ -z "${APP_KEY:-}" ]; then
    echo "[entrypoint] WARNING: APP_KEY is not set; generating temporary runtime key." >&2
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
fi

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_PATH")"
    if [ ! -f "$DB_PATH" ]; then
        touch "$DB_PATH"
    fi
fi

if [ "${DB_CONNECTION:-sqlite}" = "mysql" ] || [ "${DB_CONNECTION:-sqlite}" = "mariadb" ]; then
    echo "[entrypoint] Waiting for ${DB_CONNECTION} (${DB_HOST:-127.0.0.1}:${DB_PORT:-3306})..."
    php -r '
        $url  = getenv("DB_URL") ?: "";
        $host = getenv("DB_HOST") ?: "127.0.0.1";
        $port = getenv("DB_PORT") ?: "3306";
        $db   = getenv("DB_DATABASE") ?: "laravel";
        $user = getenv("DB_USERNAME") ?: "root";
        $pass = getenv("DB_PASSWORD") ?: "";

        if ($url !== "") {
            $parts = parse_url($url);
            if ($parts !== false) {
                $host = $parts["host"] ?? $host;
                $port = (string) ($parts["port"] ?? $port);
                $db   = isset($parts["path"]) ? ltrim($parts["path"], "/") : $db;
                $user = isset($parts["user"]) ? urldecode($parts["user"]) : $user;
                $pass = isset($parts["pass"]) ? urldecode($parts["pass"]) : $pass;
            }
        }

        $deadline = time() + 30;
        while (time() < $deadline) {
            try {
                new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [
                    PDO::ATTR_TIMEOUT => 3,
                ]);
                exit(0);
            } catch (Throwable $e) {
                usleep(500000);
            }
        }

        fwrite(STDERR, "[entrypoint] Database connection check timed out, proceeding...\n");
        exit(0);
    '
fi

php artisan config:clear
php artisan migrate --force

USER_COUNT="$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    try {
        echo Illuminate\Support\Facades\Schema::hasTable("users")
            ? (int) Illuminate\Support\Facades\DB::table("users")->count()
            : 0;
    } catch (Throwable $e) {
        echo -1;
    }
')"

if [ "$USER_COUNT" = "0" ] || [ "${APP_FORCE_SEED:-false}" = "true" ]; then
    echo "[entrypoint] Seeding initial demo accounts and racks..."
    php artisan db:seed --force
fi

# Ensure the published README demo account exists (idempotent, never
# touches existing accounts or their passwords).
php artisan db:seed --class=DemoAccountSeeder --force

php artisan config:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache database

export PORT="${PORT:-8080}"
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf

php-fpm -D
exec nginx -g 'daemon off;'
