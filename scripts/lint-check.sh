#!/bin/bash
cd /var/www/html
php -l app/Controllers/HomeController.php
php -l app/Services/PasswordResetService.php
php -l views/auth/forgot.php
php -l views/auth/reset.php
php -l views/auth/login.php
php -l index.php
php -r 'foreach(["en","fr","ar"] as $l){ json_decode(file_get_contents("locales/$l.json"), true); } echo "json OK\n";'
php scripts/pwreset-test.php
