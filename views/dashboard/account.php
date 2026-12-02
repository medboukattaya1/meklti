<div class="card">
    <h1><?= e(t('account.title')) ?></h1>
    <p class="muted"><?= e(t('account.help')) ?></p>

    <form method="post" action="<?= url('dashboard/account/email') ?>" class="form">
        <?= csrf_field() ?>
        <h2 class="account-section-title"><?= e(t('account.email_section')) ?></h2>
        <div class="field">
            <label for="email"><?= e(t('fields.email')) ?></label>
            <input type="email" id="email" name="email" value="<?= e($user['email']) ?>" dir="ltr" required>
            <?php if (!empty($errors['email'])): ?>
                    <p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="password"><?= e(t('account.current_password')) ?></label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
            <?php if (!empty($errors['password'])): ?>
                    <p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?>
            <p class="muted small"><?= e(t('account.email_confirm_password')) ?></p>
        </div>
        <button type="submit" class="btn btn-primary"><?= e(t('dash.save')) ?></button>
    </form>
</div>

<div class="card">
    <form method="post" action="<?= url('dashboard/account/password') ?>" class="form">
        <?= csrf_field() ?>
        <h2 class="account-section-title"><?= e(t('account.password_section')) ?></h2>
        <div class="field">
            <label for="current_password"><?= e(t('account.current_password')) ?></label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
            <?php if (!empty($errors['current_password'])): ?>
                    <p class="field-error"><?= e($errors['current_password']) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="new_password"><?= e(t('fields.password')) ?></label>
            <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>
            <?php if (!empty($errors['new_password'])): ?>
                    <p class="field-error"><?= e($errors['new_password']) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="new_password_confirm"><?= e(t('fields.password_confirm')) ?></label>
            <input type="password" id="new_password_confirm" name="new_password_confirm" autocomplete="new-password" minlength="8" required>
            <?php if (!empty($errors['new_password_confirm'])): ?>
                    <p class="field-error"><?= e($errors['new_password_confirm']) ?></p><?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary"><?= e(t('dash.save')) ?></button>
    </form>
</div>
