<div class="auth-wrap">
    <div class="auth-card center">
        <span class="auth-error-icon">🔒</span>
        <h1><?= e(t('setup.locked')) ?></h1>
        <p class="auth-sub"><?= e(t('setup.locked_desc')) ?></p>
        <a class="btn btn-primary btn-block" href="<?= url('login') ?>"><?= e(t('auth.login')) ?></a>
    </div>
</div>