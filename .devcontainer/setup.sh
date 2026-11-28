#!/usr/bin/env bash
# Codespace setup: MySQL (MariaDB) + PHP mysqli install, database import
# Dobara chalana safe hai.

echo "==> Installing MariaDB..."
sudo apt-get update -y
sudo DEBIAN_FRONTEND=noninteractive apt-get install -y mariadb-server

echo "==> Installing PHP mysqli..."
if ! php -m | grep -qi '^mysqli$'; then
  if command -v docker-php-ext-install >/dev/null 2>&1; then
    sudo docker-php-ext-install mysqli
  else
    sudo DEBIAN_FRONTEND=noninteractive apt-get install -y php-mysql
  fi
fi
php -m | grep -qi '^mysqli$' && echo "mysqli OK" || echo "!! mysqli install NAHI hua"

echo "==> Starting MariaDB..."
sudo service mariadb start || sudo service mysql start
sleep 3

echo "==> Creating database..."
sudo mysql -e "CREATE DATABASE IF NOT EXISTS brilliant_directory CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS 'bd'@'localhost' IDENTIFIED BY 'bd';
GRANT ALL PRIVILEGES ON brilliant_directory.* TO 'bd'@'localhost';
FLUSH PRIVILEGES;"

if [ "$(sudo mysql -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='brilliant_directory' AND table_name='users'")" = "0" ]; then
  sudo mysql brilliant_directory < install.sql && echo "Database import OK"
else
  echo "Database pehle se maujood hai"
fi

mkdir -p uploads
chmod -R 777 uploads

echo "Setup complete."
