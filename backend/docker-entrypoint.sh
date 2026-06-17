#!/bin/sh
set -e

# Wait for DB connection
echo "Waiting for database..."
until php -r "
try {
    \$host = getenv('DB_HOST') ?: 'db';
    \$port = getenv('DB_PORT') ?: '3306';
    \$db   = getenv('DB_DATABASE') ?: 'db_auction';
    \$user = getenv('DB_USERNAME') ?: 'root';
    \$pass = getenv('DB_PASSWORD') ?: '';
    new PDO(\"mysql:host=\$host;port=\$port;dbname=\$db\", \$user, \$pass);
    exit(0);
} catch (Exception \$e) {
    exit(1);
}
" 2>/dev/null; do
    echo "Database not ready yet, retrying in 2 seconds..."
    sleep 2
done
echo "Database is connected!"

# Run migrations
echo "Running database migrations..."
php artisan migrate --force

# Create storage link if not exists
echo "Ensuring storage symlink..."
php artisan storage:link --force || true

# Execute the CMD passed to docker run
exec "$@"
