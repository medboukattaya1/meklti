#!/bin/bash
cd /var/www/html
php -l views/public/landing.php
php -r 'foreach(["en","fr","ar"] as $l){ json_decode(file_get_contents("locales/$l.json"), true); } echo "json OK\n";'
