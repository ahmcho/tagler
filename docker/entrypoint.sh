#!/bin/sh
set -e

echo "Running database migrations..."
php artisan migrate --force

echo "Adding the modules to the database..."
php artisan db:seed --class="Database\\Seeders\\ModuleSeeder" --force

echo "Installing the default theme when it is missing..."
php artisan db:seed --class="Tagler\\Modules\\Theme\\Database\\Seeders\\ThemeSeeder" --force

if grep -q '^APP_KEY=$' /var/www/app/.env 2>/dev/null; then
    echo "Generating Laravel application key..."
    php artisan key:generate --force
fi

# Shows the token of the setup screen in the log while the application has no user.
php artisan tagler:setup:token

trap 'kill -TERM $PHP_PID $VITE_PID 2>/dev/null' TERM INT

# A state file from an earlier container run can hold a PID that a new process now uses.
# Octane then reports "Server is already running" and does not start.
rm -f "${OCTANE_STATE_FILE:-storage/logs/octane-server-state.json}"

php artisan octane:start --server=swoole --host=0.0.0.0 --port="${APP_PORT:-8000}" &
PHP_PID=$!

npm run dev &
VITE_PID=$!

wait $PHP_PID $VITE_PID
