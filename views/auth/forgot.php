<div class="auth-wrap">
    <div class="auth-card">
        <a class="brand auth-brand" href="<?= url('') ?>">
            <?php if (brand_logo()): ?>
                    <img class="brand-logo" src="<?= e(brand_logo()) ?>" alt="<?= e(APP_NAME) ?>">
            <?php else: ?>
                    <span class="brand-mark">م</span>
                    <span class="brand-name"><?= e(APP_NAME) ?></span>
            <?php endif; ?>
        </a>
        <h1><?= e(t('auth.forgot')) ?></h1>
        <p class="auth-sub"><?= e(t('auth.forgot_sub')) ?></p>
        <form method="post" action="<?= url('forgot-password') ?>" class="form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="email"><?= e(t('fields.email')) ?></label>
                <input type="email" id="email" name="email" required autocomplete="email" autofocus>
            </div>
            <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.forgot_send')) ?></button>
        </form>
        <p class="auth-alt">
            <a href="<?= url('login') ?>">← <?= e(t('auth.back_to_login')) ?></a>
        </p>
        <div class="lang-switch lang-switch-center">
            <?php foreach (['fr' => 'FR', 'en' => 'EN', 'ar' => 'ع'] as $l => $label): ?>
                    <a class="lang-link<?= i18n_locale() === $l ? ' active' : '' ?>"
                        href="<?= url('lang?lang=' . $l) ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>
