#!/usr/bin/env bash
set -euo pipefail

# Render injects PORT at runtime (default: 10000)
PORT="${PORT:-10000}"
if ! [[ "$PORT" =~ ^[0-9]+$ ]]; then
    echo "ERROR: Invalid PORT value: $PORT" >&2
    exit 1
fi

# Configure Apache to listen on 0.0.0.0:$PORT
echo "Listen 0.0.0.0:${PORT}" > /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \*:[0-9_A-Za-z]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure session storage directory exists and is writable by Apache
SESSION_DIR="${SESSION_SAVE_PATH:-/tmp/php_sessions}"
mkdir -p "$SESSION_DIR"
chown www-data:www-data "$SESSION_DIR"
chmod 700 "$SESSION_DIR"

# Optional one-shot schema initialization when AUTO_INIT_DB=true
if [[ "${AUTO_INIT_DB:-false}" == "true" ]]; then
    echo "AUTO_INIT_DB=true: running database/init.php..."
    php /var/www/html/database/init.php || echo "WARNING: database/init.php failed (check DB env vars)." >&2
fi

echo "Starting Apache on 0.0.0.0:${PORT}..."
exec apache2-foreground
