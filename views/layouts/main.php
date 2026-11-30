<?php /** Main layout — public pages, auth pages, dashboard, admin. */
$isRtl = i18n_dir() === 'rtl';
$lang = i18n_locale();
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e(i18n_dir()) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e(APP_TAGLINE) ?>">
    <title><?= e($title ?? APP_NAME) ?> · <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="icon" type="image/png" href="/assets/images/favicon.png"  sizes="48x48">
    <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
<?php
$__path = current_path();
if (str_starts_with($__path, 'dashboard') || str_starts_with($__path, 'admin')) {
    $css = 'dashboard.css';
} elseif (str_starts_with($__path, 'r/')) {
    $css = 'restaurant.css';
} elseif (in_array($__path, ['login', 'register', 'setup'], true)) {
    $css = 'auth.css';
} else {
    $css = 'landing.css';
}
?>
    <link rel="stylesheet" href="<?= asset('css/' . $css) ?>">
</head>

<body class="page-<?= e(str_replace('/', '-', current_path() ?: 'home')) ?><?= $isRtl ? ' rtl' : '' ?>">
    <?php
    $__flash = flash();
    ?>
    <div id="toasts" class="toasts" aria-live="polite">
        <?php if ($__flash): ?>
            <div class="toast toast-<?= e($__flash['type']) ?>"><?= e($__flash['message']) ?></div>
        <?php endif; ?>
    </div>
    <?= $content ?>
    <script src="<?= asset('js/main.js') ?>" defer></script>
    <script src="<?= asset('js/notifications.js') ?>" defer></script>
    <?php if (str_starts_with(current_path(), 'dashboard') || str_starts_with(current_path(), 'admin')): ?>
        <script src="<?= asset('js/dashboard.js') ?>" defer></script>
    <?php endif; ?>
    <?php if (str_starts_with(current_path(), 'dashboard/menu')): ?>
        <script src="<?= asset('js/menu.js') ?>" defer></script>
    <?php endif; ?>
</body>

</html>