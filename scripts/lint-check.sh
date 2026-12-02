#!/bin/bash
cd /var/www/html
php -l app/Controllers/AdminController.php
php -l app/Services/InvitationService.php
php -l views/admin/invitations.php
php -r 'foreach(["en","fr","ar"] as $l){ json_decode(file_get_contents("locales/$l.json"), true); } echo "json OK\n";'
