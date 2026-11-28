<div class="card">
    <h1><?= e(t('nav.settings')) ?></h1>
    <form method="post" action="<?= url('dashboard/settings') ?>" class="form">
        <?= csrf_field() ?>
        <div class="field">
            <label for="slug"><?= e(t('fields.public_url')) ?></label>
            <div class="slug-input">
                <span class="slug-prefix" dir="ltr"><?= e($publicUrl) ?>/</span>
                <input type="text" id="slug" name="slug" value="<?= e($r['slug']) ?>" dir="ltr" required>
            </div>
            <button type="button" class="btn btn-ghost btn-sm" id="suggestSlugs"
                data-base="<?= e($r['name']) ?>"><?= e(t('settings.suggest')) ?></button>
            <div class="slug-suggestions" id="slugSuggestions"></div>
            <?php if (!empty($errors['slug'])): ?>
                <p class="field-error"><?= e($errors['slug']) ?></p><?php endif; ?>
            <p class="muted small"><?= e(t('settings.slug_warning')) ?></p>
        </div>
        <div class="field">
            <label for="currency"><?= e(t('fields.currency')) ?></label>
            <input type="text" id="currency" name="currency" value="<?= e($r['currency'] ?? 'TND') ?>" dir="ltr"
                maxlength="3" required>
        </div>
        <label class="check-field">
            <input type="checkbox" name="published" value="1" <?= !empty($r['published']) ? 'checked' : '' ?>>
            <span><?= e(t('settings.published')) ?></span>
        </label>
        <button type="submit" class="btn btn-primary"><?= e(t('dash.save')) ?></button>
    </form>
</div>