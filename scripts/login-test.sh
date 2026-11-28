#!/bin/bash
rm -f /tmp/cj
curl -sk https://meklti.ddev.site/login -c /tmp/cj -o /tmp/loginform.html
TOKEN=$(grep -oE 'name="_csrf" value="[^"]+' /tmp/loginform.html | sed 's/.*value="//')
echo "csrf=${TOKEN:0:12}..."
echo "--- login POST headers ---"
curl -sk -b /tmp/cj -c /tmp/cj -o /dev/null -D - \
  --data-urlencode "_csrf=${TOKEN}" \
  --data-urlencode "email=admin@meklti.test" \
  --data-urlencode "password=StrongPass123" \
  https://meklti.ddev.site/login | grep -iE 'HTTP/|location|set-cookie'
echo "--- follow-up GETs ---"
for p in /dashboard /admin /admin/users /admin/settings /dashboard/qr; do
  code=$(curl -sk -b /tmp/cj -c /tmp/cj -o /dev/null -w '%{http_code}' -D /tmp/hdr "https://meklti.ddev.site${p}")
  loc=$(grep -i '^location' /tmp/hdr | tr -d '\r' | head -1)
  echo "${p} -> ${code} ${loc}"
done
