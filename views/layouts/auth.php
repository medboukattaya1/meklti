<?php /** Auth pages layout (login, register, setup). */ ?>
<!DOCTYPE html>
<html lang="<?= e(i18n_locale()) ?>" dir="<?= e(i18n_dir()) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="/assets/images/favicon.png"  sizes="48x48">
    <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
</head>

<body class="auth-page<?= i18n_dir() === 'rtl' ? ' rtl' : '' ?>">
    <div id="toasts" class="toasts" aria-live="polite"></div>
    <?php
    $__flash = flash();
    if ($__flash):
        ?>
        <div class="toast toast-<?= e($__flash['type']) ?>"><?= e($__flash['message']) ?></div>
    <?php endif; ?>
    <?= $content ?>
    <script src="<?= asset('js/main.js') ?>" defer></script>
</body>

</html>