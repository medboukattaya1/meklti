<div class="card">
    <h1><?= e(t('admin.settings')) ?></h1>
    <form method="post" action="<?= url('admin/settings') ?>" class="form">
        <?= csrf_field() ?>
        <div class="field">
            <label><?= e(t('admin.platform_name')) ?></label>
            <input type="text" name="platformName" value="<?= e($settings['platformName'] ?? APP_NAME) ?>" required>
        </div>
        <div class="field">
            <label><?= e(t('admin.tagline')) ?></label>
            <input type="text" name="tagline" value="<?= e($settings['tagline'] ?? APP_TAGLINE) ?>">
        </div>
        <div class="field">
            <label><?= e(t('admin.free_plan_note')) ?></label>
            <textarea name="freePlanNote" rows="2"><?= e($settings['freePlanNote'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><?= e(t('dash.save')) ?></button>
    </form>
</div>