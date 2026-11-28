#!/usr/bin/env bash
# MySQL aur PHP server chalao (port 8080). Errors /tmp/php-server.log mein jate hain.
sudo service mariadb start >/dev/null 2>&1 || sudo service mysql start >/dev/null 2>&1
pkill -f "0.0.0.0:8080" 2>/dev/null || true
cd "$(dirname "$0")/.."
export DB_HOST=localhost DB_USER=bd DB_PASS=bd DB_NAME=brilliant_directory
setsid nohup php -d display_errors=1 -d error_reporting=E_ALL -S 0.0.0.0:8080 -t . > /tmp/php-server.log 2>&1 &
sleep 1
echo "Site chal rahi hai: Ports tab mein port 8080 ka globe icon dabayein."
