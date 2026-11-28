<form method="post" action="<?= url('onboarding/save/2') ?>" class="form">
    <?= csrf_field() ?>
    <div class="field-row">
        <div class="field">
            <label for="phone"><?= e(t('fields.phone')) ?></label>
            <input type="tel" id="phone" name="phone" required value="<?= e($r['phone'] ?? '') ?>" dir="ltr">
            <?php if (!empty($errors['phone'])): ?>
                <p class="field-error"><?= e($errors['phone']) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="whatsapp"><?= e(t('fields.whatsapp')) ?></label>
            <input type="tel" id="whatsapp" name="whatsapp" value="<?= e($r['whatsapp'] ?? '') ?>" dir="ltr">
        </div>
    </div>
    <div class="field">
        <label for="email"><?= e(t('fields.email')) ?> <span
                class="muted">(<?= e(t('common.optional')) ?>)</span></label>
        <input type="email" id="email" name="email" value="<?= e($r['email'] ?? '') ?>">
        <?php if (!empty($errors['email'])): ?>
            <p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
    </div>
    <div class="field-row">
        <div class="field">
            <label for="website"><?= e(t('fields.website')) ?></label>
            <input type="url" id="website" name="website" value="<?= e($r['website'] ?? '') ?>" dir="ltr">
        </div>
        <div class="field">
            <label for="facebook"><?= e(t('fields.facebook')) ?></label>
            <input type="url" id="facebook" name="facebook" value="<?= e($r['facebook'] ?? '') ?>" dir="ltr">
        </div>
    </div>
    <div class="field">
        <label for="instagram"><?= e(t('fields.instagram')) ?></label>
        <input type="url" id="instagram" name="instagram" value="<?= e($r['instagram'] ?? '') ?>" dir="ltr">
    </div>
    <div class="onb-actions">
        <a class="btn btn-ghost btn-lg" href="<?= url('onboarding/step/1') ?>"><?= e(t('onb.back')) ?></a>
        <button type="submit" class="btn btn-primary btn-lg"><?= e(t('onb.next')) ?></button>
    </div>
</form>