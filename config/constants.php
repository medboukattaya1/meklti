<?php
define('APP_NAME', 'Meklti');
define('APP_NAME_AR', 'ماكلتي');
define('APP_TAGLINE', 'Menu Digital QR Code pour Restaurants en Tunisie');
define('APP_VERSION', '1.0.0');

define('DEFAULT_LOCALE', 'fr');
define('APP_TIMEZONE', 'Africa/Tunis');
define('DEFAULT_CURRENCY', 'TND');

define('SESSION_NAME', 'MEKLTI_SESS');
define('CSRF_TOKEN_NAME', '_csrf');
define('SESSION_IDLE_TIMEOUT', 2592000); // 30 days in seconds
define('SESSION_LIFETIME', 2592000); // session cookie lifetime: 30 days

define('UPLOAD_MAX_SIZE', 6 * 1024 * 1024); // 6 MB
define('UPLOAD_ALLOWED_MIME', ['image/jpeg', 'image/png', 'image/webp']);

define('INVITATION_DEFAULT_TTL_DAYS', 14);
define('PERMANENT_PLAN_PRICE', 250); // TND, one-time permanent subscription
define('LOGIN_RATE_LIMIT_MAX', 6);
define('LOGIN_RATE_LIMIT_WINDOW', 600); // seconds

define('RESTAURANT_TYPES', [
    'restaurant' => 'Restaurant',
    'cafe' => 'Café',
    'fastfood' => 'Fast food',
    'pizzeria' => 'Pizzeria',
    'bakery' => 'Bakery',
    'pastry' => 'Pastry shop',
    'tunisian' => 'Traditional Tunisian food',
    'seafood' => 'Seafood',
    'other' => 'Other',
]);

define('WEEKDAYS', ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']);

define('MENUS_LAYOUTS', ['list', 'cards']);
define('PAGE_LANGUAGES', ['fr', 'en', 'ar']);
