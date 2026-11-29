#!/bin/bash
cd /var/www/html || exit 1
fail=0
for f in config/*.php app/Controllers/*.php app/Helpers/*.php app/Middleware/*.php app/Services/*.php scripts/migrate-to-db.php setup.php index.php; do
  php -l "$f" > /dev/null 2>&1 || { echo "FAIL: $f"; fail=1; }
done
[ "$fail" -eq 0 ] && echo "LINT OK"
