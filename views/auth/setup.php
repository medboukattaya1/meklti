<div class="auth-wrap">
    <div class="auth-card">
        <h1><?= e(t('setup.title')) ?></h1>
        <p class="auth-sub"><?= e(t('setup.desc')) ?></p>
        <form method="post" action="<?= url('setup') ?>" class="form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="name"><?= e(t('fields.full_name')) ?></label>
                <input type="text" id="name" name="name" required value="<?= e($values['name'] ?? '') ?>">
                <?php if (!empty($errors['name'])): ?>
                    <p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="email"><?= e(t('fields.email')) ?></label>
                <input type="email" id="email" name="email" required value="<?= e($values['email'] ?? '') ?>">
                <?php if (!empty($errors['email'])): ?>
                    <p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="password"><?= e(t('fields.password')) ?></label>
                    <input type="password" id="password" name="password" required autocomplete="new-password">
                    <?php if (!empty($errors['password'])): ?>
                        <p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="password_confirm"><?= e(t('fields.password_confirm')) ?></label>
                    <input type="password" id="password_confirm" name="password_confirm" required
                        autocomplete="new-password">
                    <?php if (!empty($errors['password_confirm'])): ?>
                        <p class="field-error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
                </div>
            </div>
            <?php if (!empty($errors['csrf'])): ?>
                <p class="field-error"><?= e($errors['csrf']) ?></p><?php endif; ?>
            <button type="submit" class="btn btn-primary btn-block"><?= e(t('setup.create_admin')) ?></button>
        </form>
    </div>
</div>