#!/usr/bin/env bash
# MariaDB start karo (agar band hai) aur tayyar hone ka intezar
if sudo mysqladmin ping >/dev/null 2>&1; then echo "   MySQL already running"; exit 0; fi
echo "==> Starting MySQL..."
sudo mkdir -p /run/mysqld
sudo chown -R mysql:mysql /run/mysqld /var/lib/mysql 2>/dev/null
sudo service mariadb start >/dev/null 2>&1 || sudo service mysql start >/dev/null 2>&1 || (sudo mysqld_safe >/tmp/mysqld.log 2>&1 &)
for i in $(seq 1 20); do
  if sudo mysqladmin ping >/dev/null 2>&1; then echo "   MySQL running"; exit 0; fi
  sleep 1
done
echo "   !! MySQL start nahi hua. Log: /tmp/mysqld.log"
exit 1
