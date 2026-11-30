#!/usr/bin/env bash
# MySQL + PHP server (port 8080). PHP errors: /tmp/php-server.log
cd "$(dirname "$0")/.."
bash .devcontainer/db-start.sh || { echo "Pehle chalayein: bash .devcontainer/setup.sh"; exit 1; }

# --- PHP binary jis mein mysqli ho ---
PHPBIN=""
for p in "$(command -v php)" /usr/local/bin/php /usr/bin/php /usr/bin/php8*; do
  [ -x "$p" ] || continue
  if "$p" -m 2>/dev/null | grep -qi '^mysqli$'; then PHPBIN="$p"; break; fi
done
EXTRA=""
if [ -z "$PHPBIN" ]; then
  echo "==> mysqli load nahi hai, install kar raha hoon..."
  if command -v docker-php-ext-install >/dev/null 2>&1; then sudo docker-php-ext-install mysqli >/tmp/mysqli-install.log 2>&1; fi
  PHPBIN="$(command -v php)"
  if ! "$PHPBIN" -m | grep -qi '^mysqli$'; then
    SO=$(find / -name 'mysqli.so' 2>/dev/null | head -1)
    [ -n "$SO" ] && EXTRA="-d extension=$SO"
  fi
fi
echo "   PHP: $PHPBIN $($PHPBIN -r 'echo PHP_VERSION;') | mysqli: $($PHPBIN $EXTRA -r 'echo function_exists("mysqli_connect") ? "OK" : "MISSING";')"

# --- Port 8080 par jo bhi purana server ho, band karo ---
pkill -f -- "-S 0.0.0.0:8080" 2>/dev/null
command -v fuser >/dev/null 2>&1 && sudo fuser -k 8080/tcp >/dev/null 2>&1
for i in 1 2 3 4 5; do (exec 3<>/dev/tcp/127.0.0.1/8080) 2>/dev/null || break; sleep 1; done

export DB_HOST=127.0.0.1 DB_USER=bd DB_PASS=bd DB_NAME=brilliant_directory
setsid nohup "$PHPBIN" $EXTRA -d display_errors=1 -d error_reporting=E_ALL -d xdebug.mode=off -S 0.0.0.0:8080 -t . router.php > /tmp/php-server.log 2>&1 &
sleep 2

# --- Self check ---
OUT=$(curl -s localhost:8080 | head -c 400)
if echo "$OUT" | grep -qi "<!DOCTYPE"; then
  echo "Site chal rahi hai: Ports tab mein port 8080 ka globe icon dabayein."
else
  echo "!! Site abhi theek nahi chal rahi. Server ka jawab:"
  echo "$OUT"
  echo "--- PHP log ---"; tail -5 /tmp/php-server.log
fi
