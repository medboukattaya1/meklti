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
        <h1><?= e(t('auth.register')) ?></h1>
        <?php if (!empty($invitation['restaurantName'])): ?>
            <p class="auth-invite-line"><?= e(t('invitation.for_restaurant', ['name' => $invitation['restaurantName']])) ?>
            </p>
        <?php else: ?>
            <p class="auth-sub"><?= e(t('auth.register_sub')) ?></p>
        <?php endif; ?>
        <form method="post" action="<?= url('register') ?>" class="form" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($invitation['token']) ?>">
            <div class="field">
                <label for="name"><?= e(t('fields.full_name')) ?></label>
                <input type="text" id="name" name="name" required value="<?= e($values['name'] ?? '') ?>">
                <?php if (!empty($errors['name'])): ?>
                    <p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="email"><?= e(t('fields.email')) ?></label>
                <input type="email" id="email" name="email" required value="<?= e($values['email'] ?? $email) ?>"
                    <?= !empty($invitation['email']) ? 'readonly' : '' ?>>
                <?php if (!empty($errors['email'])): ?>
                    <p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="phone"><?= e(t('fields.phone')) ?></label>
                <input type="tel" id="phone" name="phone" required value="<?= e($values['phone'] ?? '') ?>" dir="ltr">
                <?php if (!empty($errors['phone'])): ?>
                    <p class="field-error"><?= e($errors['phone']) ?></p><?php endif; ?>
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
            <label class="check-field">
                <input type="checkbox" name="terms" value="1" required>
                <span><?= e(t('fields.terms')) ?> <a href="<?= url('about') ?>#terms"
                        target="_blank"><?= e(t('footer.terms')) ?></a></span>
            </label>
            <?php if (!empty($errors['terms'])): ?>
                <p class="field-error"><?= e($errors['terms']) ?></p><?php endif; ?>
            <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.create_account')) ?></button>
        </form>
        <div class="lang-switch lang-switch-center">
            <?php foreach (['fr' => 'FR', 'en' => 'EN', 'ar' => 'ع'] as $l => $label): ?>
                <a class="lang-link<?= i18n_locale() === $l ? ' active' : '' ?>"
                    href="<?= url('lang?lang=' . $l) ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>