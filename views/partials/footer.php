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
                <a href="https://www.facebook.com/people/Meklti/61597069351126/" target="_blank" aria-label="Facebook"><svg aria-hidden="true" viewBox="0 0 24 24"><path fill="currentColor" d="M14 8h3V4h-3c-3.3 0-5 1.9-5 5v2H6v4h3v5h4v-5h3.2l.8-4H13V9c0-.7.3-1 1-1Z"/></svg></a>
                <a href="https://www.instagram.com/meklti.tn" aria-label="Instagram" target="_blank"  ><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg></a>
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
