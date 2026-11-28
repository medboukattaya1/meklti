#!/bin/bash
# Install the customized nginx-site.conf (run on the host in WSL, NOT in the container).
cd /home/mohamedbk/ddev/projects/meklti || exit 1
cat > .ddev/nginx_full/nginx-site.conf <<'EOF'
# Meklti nginx config — project root docroot, front controller at /index.php
# Customized file (no #ddev-generated marker): DDEV will not overwrite it.

server {
    listen 80 default_server;
    listen 443 ssl default_server;

    root /var/www/html;

    ssl_certificate /etc/ssl/certs/master.crt;
    ssl_certificate_key /etc/ssl/certs/master.key;

    include /etc/nginx/monitoring.conf;

    index index.php index.htm index.html;

    sendfile off;
    error_log /dev/stdout info;
    access_log /var/log/nginx/access.log;

    # security: internal paths (must precede the php handler)
    location ~ ^/(storage|config|app|views|locales|vendor|scripts)/ {
        return 404;
    }
    location = /README.md { return 404; }

    # hidden files
    location ~* /\.(?!well-known\/) {
        deny all;
    }

    # source/backup/secret files
    location ~* (?:\.(?:bak|conf|dist|fla|in[ci]|log|psd|sh|sql|sw[op]|json|md|lock)|~)$ {
        return 404;
    }

    # static assets & uploads live under public/
    location ~* ^/(assets|uploads)/ {
        try_files $uri /index.php?$query_string;
    }

    location = /robots.txt {
        try_files /public/robots.txt =404;
    }

    # only the front controller may execute PHP
    location = /index.php {
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_pass unix:/run/php-fpm.sock;
        fastcgi_buffers 16 16k;
        fastcgi_buffer_size 32k;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param SCRIPT_NAME $fastcgi_script_name;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_intercept_errors off;
        fastcgi_read_timeout 10m;
        fastcgi_param SERVER_NAME $host;
        fastcgi_param HTTPS $fcgi_https;
        fastcgi_pass_header "X-Accel-Buffering";
        fastcgi_pass_header "X-Accel-Charset";
        fastcgi_pass_header "X-Accel-Expires";
        fastcgi_pass_header "X-Accel-Limit-Rate";
        fastcgi_pass_header "X-Accel-Redirect";
    }

    # any other .php file: not executable, not served
    location ~ \.php$ {
        return 404;
    }

    # everything else -> front controller
    location / {
        absolute_redirect off;
        try_files $uri $uri/ /index.php?$query_string;
    }

    include /etc/nginx/common.d/*.conf;
    include /mnt/ddev_config/nginx/*.conf;
}
EOF
grep -c 'ddev-generated' .ddev/nginx_full/nginx-site.conf || echo "no marker - good"
ddev restart >/dev/null 2>&1
sleep 20
echo "after restart:"
head -2 .ddev/nginx_full/nginx-site.conf
