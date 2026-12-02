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
        <h1><?= e(t('auth.reset_title')) ?></h1>
        <p class="auth-sub"><?= e(t('auth.reset_sub')) ?></p>
        <form method="post" action="<?= url('reset-password') ?>" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="field">
                <label for="password"><?= e(t('fields.password')) ?></label>
                <input type="password" id="password" name="password" minlength="8" required
                    autocomplete="new-password">
                <?php if (!empty($errors['password'])): ?>
                        <p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="password_confirm"><?= e(t('fields.password_confirm')) ?></label>
                <input type="password" id="password_confirm" name="password_confirm" minlength="8" required
                    autocomplete="new-password">
                <?php if (!empty($errors['password_confirm'])): ?>
                        <p class="field-error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.reset_button')) ?></button>
        </form>
        <p class="auth-alt">
            <a href="<?= url('login') ?>">← <?= e(t('auth.back_to_login')) ?></a>
        </p>
    </div>
</div>
