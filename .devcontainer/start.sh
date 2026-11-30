#!/usr/bin/env bash
# MySQL + PHP server (port 8080). PHP errors: /tmp/php-server.log
cd "$(dirname "$0")/.."
bash .devcontainer/db-start.sh || { echo "Pehle chalayein: bash .devcontainer/setup.sh"; exit 1; }
pkill -f "0.0.0.0:8080" 2>/dev/null || true
export DB_HOST=127.0.0.1 DB_USER=bd DB_PASS=bd DB_NAME=brilliant_directory
setsid nohup php -d display_errors=1 -d error_reporting=E_ALL -S 0.0.0.0:8080 -t . > /tmp/php-server.log 2>&1 &
sleep 1
echo "Site chal rahi hai: Ports tab mein port 8080 ka globe icon dabayein."
