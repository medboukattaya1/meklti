<?php /** Landing page header with responsive nav. */ ?>
<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a class="brand" href="<?= url('') ?>">
            <?php if (brand_logo()): ?>
                    <img class="brand-logo" src="<?= e(brand_logo()) ?>" alt="<?= e(APP_NAME) ?>">
            <?php else: ?>
                    <span class="brand-mark">م</span>
                    <span class="brand-text">
                        <span class="brand-name"><?= e(APP_NAME) ?></span>
                        <span class="brand-ar" dir="rtl"><?= e(APP_NAME_AR) ?></span>
                    </span>
            <?php endif; ?>
        </a>

        <nav class="site-nav" id="siteNav" aria-label="<?= e(t('nav.menu')) ?>">
            <a href="<?= url('') ?>#features"><?= e(t('nav.features')) ?></a>
            <a href="<?= url('') ?>#how"><?= e(t('nav.how')) ?></a>
            <a href="<?= url('about') ?>"><?= e(t('nav.about')) ?></a>
            <a href="<?= url('contact') ?>"><?= e(t('nav.contact')) ?></a>
        </nav>

        <div class="header-actions">
            <div class="lang-switch">
                <?php foreach (['ar' => 'AR', 'fr' => 'FR', 'en' => 'EN'] as $l => $label): ?>
                        <a class="lang-link<?= i18n_locale() === $l ? ' active' : '' ?>"
                            href="<?= url('lang?lang=' . $l) ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </div>
            <a class="btn btn-ghost" href="<?= url('login') ?>"><?= e(t('nav.login')) ?></a>
            <a class="btn btn-primary" href="<?= url('login') ?>"><?= e(t('nav.get_started')) ?></a>
        </div>

        <button class="nav-burger" id="navBurger" aria-label="<?= e(t('nav.menu')) ?>" aria-expanded="false"
            aria-controls="mobileMenu">
            <span></span><span></span><span></span>
        </button>
    </div>

    <!-- Mobile menu -->
    <div class="mobile-menu" id="mobileMenu" hidden>
        <nav class="mobile-menu-links" aria-label="<?= e(t('nav.menu')) ?>">
            <a href="<?= url('') ?>#features"><?= e(t('nav.features')) ?></a>
            <a href="<?= url('') ?>#how"><?= e(t('nav.how')) ?></a>
            <a href="<?= url('about') ?>"><?= e(t('nav.about')) ?></a>
            <a href="<?= url('contact') ?>"><?= e(t('nav.contact')) ?></a>
        </nav>
        <div class="mobile-menu-footer">
            <div class="lang-switch">
                <?php foreach (['ar' => 'AR', 'fr' => 'FR', 'en' => 'EN'] as $l => $label): ?>
                        <a class="lang-link<?= i18n_locale() === $l ? ' active' : '' ?>"
                            href="<?= url('lang?lang=' . $l) ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </div>
            <div class="mobile-menu-actions">
                <a class="btn btn-ghost" href="<?= url('login') ?>"><?= e(t('nav.login')) ?></a>
                <a class="btn btn-primary" href="<?= url('login') ?>"><?= e(t('nav.get_started')) ?></a>
            </div>
        </div>
    </div>
</header>
<div class="nav-backdrop" id="navBackdrop" hidden></div>
