<form method="post" action="<?= url('onboarding/save/1') ?>" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <div class="field">
        <label for="name"><?= e(t('fields.restaurant_name')) ?></label>
        <input type="text" id="name" name="name" required value="<?= e($r['name']) ?>">
        <?php if (!empty($errors['name'])): ?>
            <p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
    </div>
    <div class="field">
        <label for="type"><?= e(t('fields.restaurant_type')) ?></label>
        <select id="type" name="type">
            <?php foreach (RESTAURANT_TYPES as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= ($r['type'] ?? '') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="description"><?= e(t('fields.short_description')) ?></label>
        <textarea id="description" name="description" rows="3"
            maxlength="500"><?= e($r['description'] ?? '') ?></textarea>
    </div>
    <div class="field-row">
        <div class="field">
            <label for="logo"><?= e(t('fields.logo')) ?></label>
            <?php if (!empty($r['logo'])): ?><img class="upload-preview" src="<?= url($r['logo']) ?>"
                    alt=""><?php endif; ?>
            <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp">
            <?php if (!empty($errors['logo'])): ?>
                <p class="field-error"><?= e($errors['logo']) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="cover"><?= e(t('fields.cover')) ?></label>
            <?php if (!empty($r['cover'])): ?><img class="upload-preview wide" src="<?= url($r['cover']) ?>"
                    alt=""><?php endif; ?>
            <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp">
            <?php if (!empty($errors['cover'])): ?>
                <p class="field-error"><?= e($errors['cover']) ?></p><?php endif; ?>
        </div>
    </div>
    <div class="onb-actions">
        <span></span>
        <button type="submit" class="btn btn-primary btn-lg"><?= e(t('onb.next')) ?></button>
    </div>
</form>