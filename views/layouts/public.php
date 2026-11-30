<?php /** Public restaurant page layout. */
$lang = $lang ?? 'fr';
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($r['name'] ?? '') ?> · <?= e(APP_NAME) ?></title>
    <meta name="description" content="<?= e(mb_substr($r['description'] ?? '', 0, 150)) ?>">
        <link rel="icon" type="image/png" href="/assets/images/favicon.png"  sizes="48x48">
    <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/restaurant.css') ?>">
    <style>
        :root {
            --r-primary:
                <?= e($r['primaryColor'] ?? '#173F35') ?>
            ;
            --r-secondary:
                <?= e($r['secondaryColor'] ?? '#286B55') ?>
            ;
            --r-background:
                <?= e($r['backgroundColor'] ?? '#FFFDF8') ?>
            ;
        }
    </style>
</head>

<body class="pub-restaurant" data-lang="<?= e($lang) ?>">
    <?= $content ?>
    <script src="<?= asset('js/main.js') ?>" defer></script>
    <script src="<?= asset('js/qr.js') ?>" defer></script>
</body>

</html>
