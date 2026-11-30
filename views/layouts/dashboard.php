<?php /** Dashboard layout (owner area). */
$user = current_user();
$isRtl = i18n_dir() === 'rtl';
$__path = current_path();
$nav = dashboard_nav('');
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

<body class="dashboard<?= $isRtl ? ' rtl' : '' ?>">
    <div id="toasts" class="toasts" aria-live="polite">
        <?php $__flash = flash();
        if ($__flash): ?>
            <div class="toast toast-<?= e($__flash['type']) ?>"><?= e($__flash['message']) ?></div>
        <?php endif; ?>
    </div>
    <div class="dash-shell">
        <aside class="dash-sidebar" id="sidebar">
            <a class="dash-brand" href="<?= url('dashboard') ?>">
                <?php if (brand_logo()): ?>
                    <img class="brand-logo brand-logo-light" src="<?= e(brand_logo()) ?>" alt="<?= e(APP_NAME) ?>">
                <?php else: ?>
                    <span class="brand-mark">م</span>
                    <span class="brand-name"><?= e(APP_NAME) ?></span>
                <?php endif; ?>
            </a>
            <nav class="dash-nav">
                <?php foreach ($nav as $item):
                    $active = $__path === $item['path']; ?>
                    <a class="dash-nav-item<?= $active ? ' active' : '' ?>" href="<?= url($item['path']) ?>">
                        <span class="nav-icon" aria-hidden="true"><?= $item['icon'] ?></span>
                        <span><?= e(t($item['key'])) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="dash-sidebar-footer">
                <div class="user-chip">
                    <span class="user-avatar"><?= e(mb_substr($user['name'] ?? 'U', 0, 1)) ?></span>
                    <span class="user-name"><?= e($user['name'] ?? '') ?></span>
                </div>
                <?php if (is_admin()): ?>
                    <a class="btn btn-ghost btn-sm btn-block" href="<?= url('admin') ?>">
                        ● <?= e(t('admin.panel')) ?>
                    </a>
                <?php endif; ?>
                <a class="btn btn-ghost btn-sm btn-block" href="<?= url('logout') ?>"><?= e(t('nav.logout')) ?></a>
            </div>
        </aside>
        <div class="dash-main">
            <header class="dash-topbar">
                <button class="dash-burger" id="sidebarToggle" aria-label="<?= e(t('nav.menu')) ?>"
                    aria-expanded="false">☰</button>
                <div class="dash-topbar-title"><?= e($title ?? '') ?></div>
                <div class="dash-topbar-actions">
                    <?php if (is_admin()): $all = (new RestaurantService())->all(); ?>
                        <form method="get" action="<?= url('dashboard') ?>" class="admin-restaurant-picker">
                            <select name="restaurant" onchange="this.form.submit()" aria-label="<?= e(t('admin.restaurants')) ?>">
                                <?php if (empty($all) || empty($r)): ?>
                                    <option value=""><?= e(t('admin.restaurants')) ?></option>
                                <?php endif; ?>
                                <?php foreach ($all as $opt): ?>
                                    <option value="<?= e($opt['id']) ?>"<?= (($_GET['restaurant'] ?? $_SESSION['admin_restaurant'] ?? '') === $opt['id']) ? ' selected' : '' ?>>
                                        <?= e($opt['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <noscript><button type="submit" class="btn btn-ghost btn-sm"><?= e(t('common.save')) ?></button></noscript>
                        </form>
                        <a class="btn btn-ghost btn-sm" href="<?= url('admin/exit-restaurant') ?>">● <?= e(t('admin.panel')) ?></a>
                    <?php endif; ?>
                    <div class="lang-switch">
                        <?php foreach (['fr' => 'FR', 'en' => 'EN', 'ar' => 'ع'] as $l => $label): ?>
                            <a class="lang-link<?= i18n_locale() === $l ? ' active' : '' ?>"
                                href="<?= url('lang?lang=' . $l) ?>"><?= $label ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!empty($r['slug'])): ?>
                        <a class="btn btn-ghost btn-sm" href="<?= url('r/' . $r['slug']) ?>" target="_blank"
                            rel="noopener"><?= e(t('dash.preview')) ?></a>
                    <?php endif; ?>
                </div>
            </header>
            <main class="dash-content">
                <?= $content ?>
            </main>
        </div>
    </div>
    <script src="<?= asset('js/main.js') ?>" defer></script>
    <script src="<?= asset('js/notifications.js') ?>" defer></script>
    <script src="<?= asset('js/dashboard.js') ?>" defer></script>
    <?php if ($__path === 'dashboard/menu'): ?>
        <script src="<?= asset('js/menu.js') ?>" defer></script>
    <?php endif; ?>
</body>

</html>
