#!/usr/bin/env bash
# Codespace pehli baar banne par: MySQL (MariaDB) + mysqli install, database import
set -e

sudo apt-get update -y
sudo apt-get install -y mariadb-server

# PHP mysqli extension
if ! php -m | grep -qi mysqli; then
  sudo docker-php-ext-install mysqli
fi

sudo service mariadb start
sleep 3

sudo mysql -e "CREATE DATABASE IF NOT EXISTS brilliant_directory CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS 'bd'@'localhost' IDENTIFIED BY 'bd';
GRANT ALL PRIVILEGES ON brilliant_directory.* TO 'bd'@'localhost';
FLUSH PRIVILEGES;"

sudo mysql brilliant_directory < install.sql

mkdir -p uploads
chmod -R 777 uploads

echo "Setup complete."
