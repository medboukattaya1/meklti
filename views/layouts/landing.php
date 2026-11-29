<?php /** Landing page layout (public marketing). */ ?>
<!DOCTYPE html>
<html lang="<?= e(i18n_locale()) ?>" dir="<?= e(i18n_dir()) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e(APP_TAGLINE) ?>">
    <title><?= e($title ?? APP_NAME) ?></title>
    <link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/landing.css') ?>">
</head>

<body class="landing<?= i18n_dir() === 'rtl' ? ' rtl' : '' ?>">
    <?php $__flash = flash(); ?>
    <div id="toasts" class="toasts" aria-live="polite" aria-atomic="true">
        <?php if ($__flash): ?>
            <div class="toast toast-<?= e($__flash['type']) ?>" role="status"><?= e($__flash['message']) ?></div>
        <?php endif; ?>
    </div>
    <?= View::partial('partials/landing_header'); ?>
    <?= $content ?>
    <?= View::partial('partials/footer'); ?>
    <script src="<?= asset('js/main.js') ?>" defer></script>
    <script src="<?= asset('js/notifications.js') ?>" defer></script>
</body>

</html>
