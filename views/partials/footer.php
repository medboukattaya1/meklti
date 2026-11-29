<?php /** Site footer. */ ?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand-light" href="<?= url('') ?>">
                <?php if (brand_logo()): ?>
                    <img class="brand-logo brand-logo-light" src="<?= e(brand_logo()) ?>" alt="<?= e(APP_NAME) ?>">
                <?php else: ?>
                    <span class="brand-mark">م</span>
                    <span class="brand-name"><?= e(APP_NAME) ?></span>
                <?php endif; ?>
            </a>
            <p class="footer-tagline"><?= e(APP_TAGLINE) ?></p>
            <div class="footer-social">
                <a href="#" aria-label="Facebook"><svg aria-hidden="true" viewBox="0 0 24 24"><path fill="currentColor" d="M14 8h3V4h-3c-3.3 0-5 1.9-5 5v2H6v4h3v5h4v-5h3.2l.8-4H13V9c0-.7.3-1 1-1Z"/></svg></a>
                <a href="#" aria-label="Instagram"><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg></a>
                <a href="#" aria-label="LinkedIn"><svg aria-hidden="true" viewBox="0 0 24 24"><path fill="currentColor" d="M6 8H3v12h3V8Zm.2-3.5C6.2 3.7 5.5 3 4.5 3S2.8 3.7 2.8 4.5 3.5 6 4.5 6s1.7-.7 1.7-1.5ZM11 8H8v12h3v-6.3c0-1.7.8-2.7 2.3-2.7 1.4 0 1.7 1 1.7 2.6V20h3v-7.3c0-3.2-1.7-4.7-4.1-4.7-1.5 0-2.5.8-2.9 1.5V8Z"/></svg></a>
            </div>
        </div>
        <div class="footer-col">
            <h4><?= e(t('footer.product')) ?></h4>
            <a href="<?= url('') ?>#features"><?= e(t('nav.features')) ?></a>
            <a href="<?= url('') ?>#how"><?= e(t('nav.how')) ?></a>
            <a href="<?= url('') ?>#pricing"><?= e(t('nav.pricing')) ?></a>
        </div>
        <div class="footer-col">
            <h4><?= e(t('footer.company')) ?></h4>
            <a href="<?= url('about') ?>"><?= e(t('nav.about')) ?></a>
            <a href="<?= url('contact') ?>"><?= e(t('nav.contact')) ?></a>
        </div>
        <div class="footer-col">
            <h4><?= e(t('footer.legal')) ?></h4>
            <a href="<?= url('about') ?>#terms"><?= e(t('footer.terms')) ?></a>
            <a href="<?= url('about') ?>#privacy"><?= e(t('footer.privacy')) ?></a>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <p>© <?= date('Y') ?> <?= e(APP_NAME) ?> · <?= e(APP_NAME_AR) ?> — <?= e(t('footer.made_in_tunisia')) ?></p>
        </div>
    </div>
</footer>
