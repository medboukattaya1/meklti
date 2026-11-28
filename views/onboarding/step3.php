<form method="post" action="<?= url('onboarding/save/3') ?>" class="form">
    <?= csrf_field() ?>
    <div class="field">
        <label for="country"><?= e(t('fields.country')) ?></label>
        <input type="text" id="country" name="country" value="<?= e($r['country'] ?? 'Tunisia') ?>">
    </div>
    <div class="field-row">
        <div class="field">
            <label for="city"><?= e(t('fields.city')) ?></label>
            <input type="text" id="city" name="city" required value="<?= e($r['city'] ?? '') ?>">
            <?php if (!empty($errors['city'])): ?>
                <p class="field-error"><?= e($errors['city']) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="mapsUrl"><?= e(t('fields.maps_url')) ?> <span
                    class="muted">(<?= e(t('common.optional')) ?>)</span></label>
            <input type="url" id="mapsUrl" name="mapsUrl" value="<?= e($r['mapsUrl'] ?? '') ?>" dir="ltr">
            <?php if (!empty($errors['mapsUrl'])): ?>
                <p class="field-error"><?= e($errors['mapsUrl']) ?></p><?php endif; ?>
        </div>
    </div>
    <div class="field">
        <label for="address"><?= e(t('fields.address')) ?> <span
                class="muted">(<?= e(t('common.optional')) ?>)</span></label>
        <input type="text" id="address" name="address" value="<?= e($r['address'] ?? '') ?>">
    </div>
    <div class="onb-actions">
        <a class="btn btn-ghost btn-lg" href="<?= url('onboarding/step/2') ?>"><?= e(t('onb.back')) ?></a>
        <button type="submit" class="btn btn-primary btn-lg"><?= e(t('onb.next')) ?></button>
    </div>
</form>