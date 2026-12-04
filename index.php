<?php
/**
 * Meklti — front controller (project root).
 * All dynamic requests are routed here (see .htaccess / nginx conf).
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/mailer.php';
require_once VENDOR_PATH . '/qrcode/QREncoder.php';

foreach ([
    HELPERS_PATH . '/UrlHelper.php',
    HELPERS_PATH . '/ValidationHelper.php',
    HELPERS_PATH . '/CaptchaHelper.php',
    HELPERS_PATH . '/ResponseHelper.php',
    HELPERS_PATH . '/ViewHelper.php',
    SERVICES_PATH . '/I18n.php',
    SERVICES_PATH . '/SessionService.php',
    SERVICES_PATH . '/JsonStorage.php',
    SERVICES_PATH . '/QRCodeService.php',
    SERVICES_PATH . '/UploadService.php',
    SERVICES_PATH . '/AuthService.php',
    SERVICES_PATH . '/InvitationService.php',
    SERVICES_PATH . '/RestaurantService.php',
    SERVICES_PATH . '/MenuService.php',
    SERVICES_PATH . '/Mailer.php',
    SERVICES_PATH . '/PasswordResetService.php',
    SERVICES_PATH . '/VisitCounter.php',
    SERVICES_PATH . '/InvitationMailer.php',
    MIDDLEWARE_PATH . '/AuthMiddleware.php',
    MIDDLEWARE_PATH . '/AdminMiddleware.php',
    MIDDLEWARE_PATH . '/CsrfMiddleware.php',
    CONTROLLERS_PATH . '/HomeController.php',
    CONTROLLERS_PATH . '/InvitationController.php',
    CONTROLLERS_PATH . '/OnboardingController.php',
    CONTROLLERS_PATH . '/RestaurantController.php',
    CONTROLLERS_PATH . '/MenuController.php',
    CONTROLLERS_PATH . '/QRController.php',
    CONTROLLERS_PATH . '/PublicController.php',
    CONTROLLERS_PATH . '/AdminController.php',
] as $f) {
    require_once $f;
}

session_boot();

// A POST that exceeded post_max_size arrives with empty $_POST/$_FILES —
// handle it gracefully (flash + redirect) instead of failing CSRF with a 500-ish flow.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && empty($_POST) && empty($_FILES)
    && ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0)) {
    flash('error', t('upload.too_large'));
    redirect($_SERVER['HTTP_REFERER'] ?? current_path() ?: '');
}

$path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/', '/');
// strip subdirectory base (when public/ is not the docroot)
$base = trim(parse_url(BASE_URL, PHP_URL_PATH) ?? '', '/');
if ($base !== '' && str_starts_with($path, $base)) {
    $path = trim(substr($path, strlen($base)), '/');
}

if ($path === "index.php") {
    $path = "";
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Static assets & uploads live under public/ — serve them from the front
// controller when the project root is the docroot (nginx/Apache fallthrough).
if (preg_match('#^(assets|uploads)/#', $path)) {
    $file = PUBLIC_PATH . '/' . $path;
    $realBase = realpath(PUBLIC_PATH);
    $realFile = realpath($file);
    if ($realFile && str_starts_with($realFile, $realBase) && is_file($realFile)) {
        $mime = ['css' => 'text/css', 'js' => 'application/javascript', 'svg' => 'image/svg+xml',
                 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                 'webp' => 'image/webp', 'gif' => 'image/gif', 'ico' => 'image/x-icon',
                 'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf'][
                     strtolower(pathinfo($realFile, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($realFile));
        readfile($realFile);
        exit;
    }
    http_response_code(404);
    echo 'Not found';
    exit;
}

// sitemap.xml — dynamic: static pages + every indexable restaurant page
if ($path === 'sitemap.xml' && $method === 'GET') {
    (new PublicController())->sitemap();
}
// robots.txt — crawl rules + sitemap pointer
if ($path === 'robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /dashboard\nDisallow: /login\nDisallow: /onboarding\n\nSitemap: " . rtrim(BASE_URL, '/') . "/sitemap.xml\n";
    exit;
}
// language switch (no CSRF needed)
if ($path === 'lang') {
    (new HomeController())->setLocale();
}

try {
    // ─── public routes ──────────────────────────────────────────────────
    switch (true) {
        case $path === '':
            (new HomeController())->landing();
            break;

        case $path === 'login' && $method === 'GET':
            (new HomeController())->loginForm();
            break;
        case $path === 'login' && $method === 'POST':
            CsrfMiddleware::handle();
            (new HomeController())->loginSubmit();
            break;
        case $path === 'forgot-password' && $method === 'GET':
            (new HomeController())->forgotForm();
            break;
        case $path === 'forgot-password' && $method === 'POST':
            CsrfMiddleware::handle();
            (new HomeController())->forgotSubmit();
            break;
        case $path === 'reset-password' && $method === 'GET':
            (new HomeController())->resetForm();
            break;
        case $path === 'reset-password' && $method === 'POST':
            CsrfMiddleware::handle();
            (new HomeController())->resetSubmit();
            break;

        case $path === 'logout':
            (new HomeController())->logout();
            break;

        case $path === 'register' && $method === 'GET':
            (new InvitationController())->registerForm();
            break;
        case $path === 'register' && $method === 'POST':
            CsrfMiddleware::handle();
            (new InvitationController())->registerSubmit();
            break;

        case $path === 'about':
            (new HomeController())->about();
            break;
        case $path === 'contact':
            if ($method === 'POST') {
                CsrfMiddleware::handle();
                (new HomeController())->contactSubmit();
            } else {
                (new HomeController())->contact();
            }
            break;

        case preg_match('#^r/([^/]+)$#', $path, $m) === 1:
            (new PublicController())->show(rawurldecode($m[1]));
            break;

        // ─── owner area ─────────────────────────────────────────────────
        case $path === 'dashboard':
            AuthMiddleware::handle();
            (new RestaurantController())->dashboard();
            break;
        case $path === 'dashboard/restaurant':
            AuthMiddleware::handle();
            if ($method === 'POST') {
                CsrfMiddleware::handle();
                (new RestaurantController())->restaurantSave();
            } else {
                (new RestaurantController())->restaurantForm();
            }
            break;
        case $path === 'dashboard/menu':
            AuthMiddleware::handle();
            (new MenuController())->manage();
            break;
        case $path === 'dashboard/hours':
            AuthMiddleware::handle();
            if ($method === 'POST') {
                CsrfMiddleware::handle();
                (new RestaurantController())->hoursSave();
            } else {
                (new RestaurantController())->hoursForm();
            }
            break;
        case $path === 'dashboard/qr':
            AuthMiddleware::handle();
            (new RestaurantController())->qrPage();
            break;
        case $path === 'dashboard/appearance':
            AuthMiddleware::handle();
            if ($method === 'POST') {
                CsrfMiddleware::handle();
                (new RestaurantController())->appearanceSave();
            } else {
                (new RestaurantController())->appearanceForm();
            }
            break;
        case $path === 'dashboard/account':
            AuthMiddleware::handle();
            (new RestaurantController())->accountForm();
            break;
        case $path === 'dashboard/account/email' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new RestaurantController())->emailSave();
            break;
        case $path === 'dashboard/account/password' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new RestaurantController())->passwordSave();
            break;
        case $path === 'dashboard/settings':
            AuthMiddleware::handle();
            if ($method === 'POST') {
                CsrfMiddleware::handle();
                (new RestaurantController())->settingsSave();
            } else {
                (new RestaurantController())->settingsForm();
            }
            break;

        // ─── onboarding ─────────────────────────────────────────────────
        case $path === 'onboarding':
            AuthMiddleware::handle();
            (new OnboardingController())->start();
            break;
        case preg_match('#^onboarding/step/(\d)$#', $path, $m) === 1:
            AuthMiddleware::handle();
            (new OnboardingController())->step((int)$m[1]);
            break;
        case preg_match('#^onboarding/(save|finish)/?(\d)?$#', $path, $m) === 1 && $method === 'POST':
            AuthMiddleware::handle();
            CsrfMiddleware::handle();
            $ctrl = new OnboardingController();
            match ($m[1]) {
                'save' => $ctrl->{'saveStep' . ($m[2] ?? '1')}(),
                'finish' => $ctrl->finish(),
            };
            break;

        // ─── menu actions ───────────────────────────────────────────────
        case $path === 'dashboard/menu/category/add' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new MenuController())->addCategory();
            break;
        case $path === 'dashboard/menu/category/edit' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new MenuController())->editCategory();
            break;
        case $path === 'dashboard/menu/category/delete' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new MenuController())->deleteCategory();
            break;
        case $path === 'dashboard/menu/category/reorder' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new MenuController())->reorderCategories();
            break;
        case $path === 'dashboard/menu/item/add' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new MenuController())->addItem();
            break;
        case $path === 'dashboard/menu/item/edit' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new MenuController())->editItem();
            break;
        case $path === 'dashboard/menu/item/toggle' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new MenuController())->toggleItem();
            break;
        case $path === 'dashboard/menu/item/delete' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new MenuController())->deleteItem();
            break;
        case $path === 'dashboard/menu/item/reorder' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new MenuController())->reorderItems();
            break;

        // ─── QR ─────────────────────────────────────────────────────────
        case $path === 'dashboard/plan/permanent' && $method === 'POST':
            AuthMiddleware::handle(); CsrfMiddleware::handle(); (new RestaurantController())->requestPermanent();
            break;
        case $path === 'dashboard/qr/download.png':
            AuthMiddleware::handle(); (new QRController())->downloadPng();
            break;
        case $path === 'dashboard/qr/download.svg':
            AuthMiddleware::handle(); (new QRController())->downloadSvg();
            break;

        // ─── slug utilities ────────────────────────────────────────────
        case $path === 'api/slug/suggestions':
            AuthMiddleware::handle(); (new RestaurantController())->slugSuggestions();
            break;
        case $path === 'api/slug/check':
            AuthMiddleware::handle(); (new RestaurantController())->checkSlug();
            break;

        // ─── admin ──────────────────────────────────────────────────────
        case $path === 'admin':
            AdminMiddleware::handle(); (new AdminController())->overview();
            break;
        case $path === 'admin/users':
            AdminMiddleware::handle(); (new AdminController())->users();
            break;
        case $path === 'admin/restaurants':
            AdminMiddleware::handle(); (new AdminController())->restaurants();
            break;
        case $path === 'admin/invitations':
            AdminMiddleware::handle(); (new AdminController())->invitations();
            break;
        case $path === 'admin/messages':
            AdminMiddleware::handle(); (new AdminController())->messages();
            break;
        case $path === 'admin/messages/delete' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->deleteMessage();
            break;
        case $path === 'admin/settings':
            AdminMiddleware::handle();
            if ($method === 'POST') {
                CsrfMiddleware::handle();
                (new AdminController())->saveSettings();
            } else {
                (new AdminController())->settings();
            }
            break;
        case $path === 'admin/invitations/create' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->createInvitation();
            break;
        case $path === 'admin/invitations/revoke' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->revokeInvitation();
            break;
        case $path === 'admin/invitations/delete' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->deleteInvitation();
            break;
        case $path === 'admin/restaurants/toggle' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->toggleRestaurant();
            break;
        case $path === 'admin/restaurants/delete' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->deleteRestaurant();
            break;
        case $path === 'admin/restaurants/edit' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->editRestaurant();
            break;
        case $path === 'admin/restaurants/plan' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->updatePlan();
            break;
        case $path === 'admin/users/delete' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->deleteUser();
            break;
        case $path === 'admin/account':
            AdminMiddleware::handle(); (new AdminController())->accountForm();
            break;
        case $path === 'admin/account/email' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->emailSave();
            break;
        case $path === 'admin/account/password' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->passwordSave();
            break;
        case $path === 'admin/users/reset-password' && $method === 'POST':
            AdminMiddleware::handle(); CsrfMiddleware::handle(); (new AdminController())->resetUserPassword();
            break;
        case $path === 'admin/exit-restaurant':
            AdminMiddleware::handle(); (new AdminController())->exitRestaurant();
            break;

        default:
            http_response_code(404);
            View::render('public/404', ['title' => '404'], 'layouts/main.php');
    }
} catch (Throwable $e) {
    error_log('[meklti] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (AuthMiddleware::wantsJson()) {
        ResponseHelper::error('Server error', 500);
    }
    http_response_code(500);
    View::render('public/500', ['title' => 'Error'], 'layouts/main.php');
}
