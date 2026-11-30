<?php
/** SMTP mail settings — invitation emails. */
define('MAIL_ENABLED', true);
define('MAIL_HOST', 'mail.meklti.tn');
define('MAIL_PORT', 465);           // SMTP SSL/TLS
define('MAIL_ENCRYPTION', 'ssl');   // ssl (implicit TLS) | tls (STARTTLS) | none
define('MAIL_USERNAME', 'admin-meklti@meklti.tn');
define('MAIL_PASSWORD', 'UHthlMPU,BQq');
define('MAIL_FROM', 'admin-meklti@meklti.tn');
define('CONTACT_TO', 'contact@meklti.tn'); // where contact-form messages are sent
define('CONTACT_WHATSAPP', '21621367577'); // international format, no '+' — used by wa.me links
define('MAIL_FROM_NAME', 'Meklti');
define('MAIL_TIMEOUT', 15);         // seconds per connection/read
