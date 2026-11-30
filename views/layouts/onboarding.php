<?php /** Onboarding wizard layout. */
$user = current_user();
$stepTitles = [1 => t('onb.step1'), 2 => t('onb.step2'), 3 => t('onb.step3'), 4 => t('onb.step4'), 5 => t('onb.step5'), 6 => t('onb.step6')];
?>
<!DOCTYPE html>
<html lang="<?= e(i18n_locale()) ?>" dir="<?= e(i18n_dir()) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? APP_NAME) ?> · <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="/assets/images/favicon.png"  sizes="48x48">
    <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
</head>

<body class="onboarding<?= i18n_dir() === 'rtl' ? ' rtl' : '' ?>">
    <div id="toasts" class="toasts" aria-live="polite">
        <?php $__flash = flash();
        if ($__flash): ?>
            <div class="toast toast-<?= e($__flash['type']) ?>"><?= e($__flash['message']) ?></div>
        <?php endif; ?>
    </div>
    <div class="onb-shell">
        <header class="onb-header">
            <a class="dash-brand" href="<?= url('') ?>">
                <?php if (brand_logo()): ?>
                    <img class="brand-logo brand-logo-light" src="<?= e(brand_logo()) ?>" alt="<?= e(APP_NAME) ?>">
                <?php else: ?>
                    <span class="brand-mark">م</span>
                    <span class="brand-name"><?= e(APP_NAME) ?></span>
                <?php endif; ?>
            </a>
            <div class="lang-switch">
                <?php foreach (['fr' => 'FR', 'en' => 'EN', 'ar' => 'ع'] as $l => $label): ?>
                    <a class="lang-link<?= i18n_locale() === $l ? ' active' : '' ?>"
                        href="<?= url('lang?lang=' . $l) ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </div>
        </header>

        <ol class="onb-steps">
            <?php foreach ($stepTitles as $n => $label): ?>
                <li class="onb-step<?= $n === ($step ?? 1) ? ' current' : ($n < ($step ?? 1) ? ' done' : '') ?>">
                    <span class="onb-step-num"><?= $n < ($step ?? 1) ? '✓' : $n ?></span>
                    <span class="onb-step-label"><?= e($label) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>

        <main class="onb-content">
            <?= $content ?>
        </main>
    </div>
    <script src="<?= asset('js/main.js') ?>" defer></script>
    <script src="<?= asset('js/dashboard.js') ?>" defer></script>
</body>

</html>
