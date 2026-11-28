<div class="auth-wrap">
    <div class="auth-card center">
        <span class="auth-error-icon">⚠️</span>
        <h1><?= e(t('invitation.invalid')) ?></h1>
        <p class="auth-sub"><?= e(t($reason ?? 'invitation.not_found')) ?></p>
        <p class="auth-alt"><?= e(t('invitation.contact_admin')) ?></p>
        <a class="btn btn-ghost btn-block" href="<?= url('') ?>"><?= e(t('nav.home')) ?></a>
    </div>
</div>