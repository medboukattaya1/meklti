#!/bin/bash
for p in "" /login /about /dashboard /admin /r/le-gourmet /r/does-not-exist /dashboard/qr /dashboard/menu /dashboard/hours; do
  code=$(curl -sk -o /dev/null -w '%{http_code}' "https://meklti.ddev.site${p}")
  echo "/${p} -> ${code}"
done
