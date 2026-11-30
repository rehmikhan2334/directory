#!/usr/bin/env bash
# Codespace setup: MySQL (MariaDB) + PHP mysqli. Dobara chalana safe hai.

echo "==> Installing MariaDB + PHP mysqli..."
if ! command -v mysqld >/dev/null 2>&1 && ! command -v mariadbd >/dev/null 2>&1; then
  sudo apt-get update -y
  sudo DEBIAN_FRONTEND=noninteractive apt-get install -y mariadb-server
fi
if ! php -m | grep -qi '^mysqli$'; then
  if command -v docker-php-ext-install >/dev/null 2>&1; then sudo docker-php-ext-install mysqli; else sudo DEBIAN_FRONTEND=noninteractive apt-get install -y php-mysql; fi
fi
php -m | grep -qi '^mysqli$' && echo "   mysqli OK" || echo "   !! mysqli install NAHI hua"

bash "$(dirname "$0")/db-start.sh"

echo "==> Creating database user..."
sudo mysql -e "CREATE DATABASE IF NOT EXISTS brilliant_directory CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS 'bd'@'localhost' IDENTIFIED BY 'bd';
CREATE USER IF NOT EXISTS 'bd'@'127.0.0.1' IDENTIFIED BY 'bd';
GRANT ALL PRIVILEGES ON brilliant_directory.* TO 'bd'@'localhost';
GRANT ALL PRIVILEGES ON brilliant_directory.* TO 'bd'@'127.0.0.1';
FLUSH PRIVILEGES;" && echo "   Database user OK"

mkdir -p uploads && chmod -R 777 uploads
echo "Setup complete. (Tables + demo data site pehli dafa khulne par khud ban jayenge)"
