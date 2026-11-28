#!/bin/bash
for p in "" /login /about /dashboard /admin /r/le-gourmet /r/does-not-exist /dashboard/qr /dashboard/menu /dashboard/hours /assets/css/main.css /assets/js/main.js /config/app.php /storage/users.json /README.md /index.php; do
  code=$(curl -sk -o /dev/null -w '%{http_code}' "https://meklti.ddev.site${p}")
  echo "/${p} -> ${code}"
done
