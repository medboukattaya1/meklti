#!/bin/bash
nginx -T 2>/dev/null | grep -n 'location' | head -20
echo ---
curl -sk -o /dev/null -w 'root: %{http_code}\n' https://meklti.ddev.site/
tail -3 /var/log/nginx/error.log
