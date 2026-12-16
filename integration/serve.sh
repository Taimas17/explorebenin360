#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../explorebenin360-backend"
export APP_ENV=testing APP_DEBUG=false SESSION_SECURE_COOKIE=false MAIL_MAILER=log
export DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/integration.sqlite"
export SESSION_DRIVER=file CACHE_STORE=array QUEUE_CONNECTION=sync
export PAYSTACK_BASE_URL=http://127.0.0.1:8091 PAYSTACK_SECRET_KEY=local-test-only
export APP_URL=http://127.0.0.1:8000 FRONTEND_URL=http://localhost:5175
export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
touch "$DB_DATABASE"
php artisan migrate --force
if php -r 'exit((new PDO("sqlite:".getenv("DB_DATABASE")))->query("SELECT COUNT(*) FROM users")->fetchColumn() ? 1 : 0);'; then
  php artisan db:seed --force
fi
php artisan db:seed --class=BeninEditorialSeeder --force
php ../integration/race.php
php -S 127.0.0.1:8091 ../integration/gateway.php &
gateway=$!
trap 'kill "$gateway" 2>/dev/null || true' EXIT
php -S "${TEST_BIND:-127.0.0.1}:8000" -t public public/index.php
