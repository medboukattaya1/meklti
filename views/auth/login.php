<div class="auth-wrap">
    <div class="auth-card">
        <a class="brand auth-brand" href="<?= url('') ?>">
            <span class="brand-mark">م</span>
            <span class="brand-name"><?= e(APP_NAME) ?></span>
        </a>
        <h1><?= e(t('auth.login')) ?></h1>
        <p class="auth-sub"><?= e(t('auth.login_sub')) ?></p>
        <form method="post" action="<?= url('login') ?>" class="form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="email"><?= e(t('fields.email')) ?></label>
                <input type="email" id="email" name="email" required autocomplete="email" autofocus>
            </div>
            <div class="field">
                <label for="password"><?= e(t('fields.password')) ?></label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.login')) ?></button>
        </form>
        <p class="auth-alt">
            <?= e(t('auth.no_account')) ?>
            <a href="<?= url('about') ?>#contact"><?= e(t('auth.request_invitation')) ?></a>
        </p>
        <div class="lang-switch lang-switch-center">
            <?php foreach (['fr' => 'FR', 'en' => 'EN', 'ar' => 'ع'] as $l => $label): ?>
                <a class="lang-link<?= i18n_locale() === $l ? ' active' : '' ?>"
                    href="<?= url('lang?lang=' . $l) ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>