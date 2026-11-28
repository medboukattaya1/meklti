<?php /** Site footer. */ ?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand-light" href="<?= url('') ?>">
                <span class="brand-mark">م</span>
                <span class="brand-name"><?= e(APP_NAME) ?></span>
            </a>
            <p class="footer-tagline"><?= e(APP_TAGLINE) ?></p>
            <div class="footer-social">
                <a href="#" aria-label="Facebook">f</a>
                <a href="#" aria-label="Instagram">◎</a>
                <a href="#" aria-label="LinkedIn">in</a>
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