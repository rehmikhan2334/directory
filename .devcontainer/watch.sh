#!/usr/bin/env bash
# Keeps the preview alive while the Codespace is running:
# every 20 seconds, if MySQL or the PHP server (port 8080) is down, start them again.
cd "$(dirname "$0")/.."
while true; do
  sleep 20
  if ! mysqladmin ping >/dev/null 2>&1 || ! curl -s -o /dev/null -m 5 localhost:8080; then
    echo "$(date '+%F %T') restarting site" >> /tmp/site-watch.log
    WATCH_CHILD=1 bash .devcontainer/start.sh >> /tmp/site-watch.log 2>&1
  fi
done
