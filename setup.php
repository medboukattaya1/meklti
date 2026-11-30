<?php
/**
 * One-time secure setup: creates the administrator account.
 * Accessible only when no admin exists yet.
 *
 * Usage: open /setup in the browser while no admin account exists,
 * or run `php setup.php <name> <email> <password>` from the project root.
 */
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

// CLI mode
if (PHP_SAPI === 'cli') {
    [$name, $email, $password] = [($argv[1] ?? ''), ($argv[2] ?? ''), ($argv[3] ?? '')];
    if (!$name || !$email || !$password) {
        fwrite(STDERR, "Usage: php setup.php <name> <email> <password>\n");
        exit(1);
    }
    create_admin_or_die($name, $email, $password);
    exit(0);
}

$auth = new AuthService();
if ($auth->countAdmins() > 0) {
    http_response_code(403);
    View::render('auth/setup_locked', ['title' => 'Setup'], 'layouts/auth.php');
    exit;
}

$errors = [];
$name = trim((string) ($_POST['name'] ?? ''));
$email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$confirm = (string) ($_POST['password_confirm'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors['csrf'] = t('validation.csrf');
    }
    if ($name === '')
        $errors['name'] = t('validation.required', ['field' => 'name']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors['email'] = t('validation.email');
    if ($msg = ValidationHelper::password($password))
        $errors['password'] = $msg;
    if ($password !== $confirm)
        $errors['password_confirm'] = t('validation.password_match');
    if (!$errors) {
        create_admin_or_die($name, $email, $password);
    }
}

View::render('auth/setup', ['title' => 'Setup', 'errors' => $errors, 'values' => ['name' => $name, 'email' => $email]], 'layouts/auth.php');

function create_admin_or_die(string $name, string $email, string $password): void
{
    $auth = new AuthService();
    if ($auth->countAdmins() > 0) {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "An administrator already exists. Setup locked.\n");
            exit(1);
        }
        redirect('login');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Invalid email or password too short (min 8).\n");
            exit(1);
        }
        return;
    }
    $admin = $auth->createAdmin($name, $email, $password);
    if (!$admin) {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Failed to create admin.\n");
            exit(1);
        }
        return;
    }
    if (PHP_SAPI === 'cli') {
        echo "Administrator created: {$admin['email']}\n";
    } else {
        login_user($admin);
        flash('success', t('setup.done'));
        redirect('admin');
    }
}
