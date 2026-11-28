#!/usr/bin/env bash
# Har dafa Codespace start hone par: MySQL aur PHP server chalao (port 8080)
sudo service mariadb start
pkill -f "php -S 0.0.0.0:8080" 2>/dev/null || true
setsid nohup php -S 0.0.0.0:8080 -t . > /tmp/php-server.log 2>&1 &
echo "Site chal rahi hai: Ports tab mein port 8080 kholein."
