<form method="post" action="<?= url('onboarding/save/5') ?>" class="form">
    <?= csrf_field() ?>
    <div class="field">
        <label for="slug"><?= e(t('fields.public_url')) ?></label>
        <div class="slug-input">
            <span class="slug-prefix" dir="ltr"><?= e(url('r/')) ?></span>
            <input type="text" id="slug" name="slug" value="<?= e($slug) ?>" dir="ltr" required>
        </div>
        <?php if (!empty($taken)): ?>
            <p class="field-error"><?= e(t('validation.slug_taken')) ?></p>
            <div class="slug-suggestions">
                <p><?= e(t('settings.suggestions')) ?>:</p>
                <?php foreach ($suggestions as $s): ?>
                    <button type="button" class="btn btn-ghost btn-sm pick-slug" data-slug="<?= e($s) ?>"><?= e($s) ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($errors['slug'])): ?>
            <p class="field-error"><?= e($errors['slug']) ?></p><?php endif; ?>
        <p class="muted small"><?= e(t('settings.slug_warning')) ?></p>
    </div>
    <div class="onb-actions">
        <a class="btn btn-ghost btn-lg" href="<?= url('onboarding/step/4') ?>"><?= e(t('onb.back')) ?></a>
        <button type="submit" class="btn btn-primary btn-lg"><?= e(t('onb.next')) ?></button>
    </div>
</form>