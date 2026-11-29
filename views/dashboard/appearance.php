<div class="card">
    <h1><?= e(t('nav.appearance')) ?></h1>
    <form method="post" action="<?= url('dashboard/appearance') ?>" enctype="multipart/form-data"
        class="form appearance-form">
        <?= csrf_field() ?>
        <div class="appearance-grid">
            <div class="appearance-fields">
                <div class="field-row">
                    <div class="field">
                        <label for="primaryColor"><?= e(t('fields.primary_color')) ?></label>
                        <input type="color" id="primaryColor" name="primaryColor"
                            value="<?= e($r['primaryColor'] ?? '#173F35') ?>">
                    </div>
                    <div class="field">
                        <label for="secondaryColor"><?= e(t('fields.secondary_color')) ?></label>
                        <input type="color" id="secondaryColor" name="secondaryColor"
                            value="<?= e($r['secondaryColor'] ?? '#286B55') ?>">
                    </div>
                </div>
                <div class="field">
                    <label for="backgroundColor"><?= e(t('fields.background_color')) ?></label>
                    <div class="color-picker-row">
                        <input type="color" id="backgroundColor" name="backgroundColor"
                            value="<?= e($r['backgroundColor'] ?? '#FFFDF8') ?>">
                        <div class="color-presets" aria-label="<?= e(t('fields.background_color')) ?>">
                            <?php foreach (['#FFFDF8', '#F7FAF8', '#F5F7FA', '#FFF7ED', '#F4F0FF', '#FFF1F2', '#F0FDFA', '#FFFBEB'] as $color): ?>
                                <button type="button" class="color-preset" data-background-color="<?= e($color) ?>"
                                    style="--swatch: <?= e($color) ?>" aria-label="<?= e($color) ?>"></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="field">
                    <label for="menuLayout"><?= e(t('fields.menu_layout')) ?></label>
                    <select id="menuLayout" name="menuLayout">
                        <option value="cards" <?= ($r['menuLayout'] ?? 'cards') === 'cards' ? ' selected' : '' ?>>
                            <?= e(t('layout.cards')) ?></option>
                        <option value="list" <?= ($r['menuLayout'] ?? '') === 'list' ? ' selected' : '' ?>>
                            <?= e(t('layout.list')) ?></option>
                    </select>
                </div>
                <div class="field">
                    <label for="language"><?= e(t('fields.page_language')) ?></label>
                    <select id="language" name="language">
                        <?php foreach (['ar' => 'AR', 'fr' => 'FR', 'en' => 'EN'] as $l => $label): ?>
                            <option value="<?= e($l) ?>" <?= ($r['language'] ?? DEFAULT_LOCALE) === $l ? ' selected' : '' ?>>
                                <?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <label class="check-field">
                    <input type="checkbox" name="showDescriptions" value="1" <?= !empty($r['showDescriptions']) ? 'checked' : '' ?>>
                    <span><?= e(t('fields.show_descriptions')) ?></span>
                </label>
                <label class="check-field">
                    <input type="checkbox" name="showUnavailable" value="1" <?= !empty($r['showUnavailable']) ? 'checked' : '' ?>>
                    <span><?= e(t('fields.show_unavailable')) ?></span>
                </label>
                <div class="field">
                    <label for="logo"><?= e(t('fields.logo')) ?></label>
                    <?php if (!empty($r['logo'])): ?><img class="upload-preview" src="<?= url($r['logo']) ?>"
                            alt=""><?php endif; ?>
                    <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="field">
                    <label for="cover"><?= e(t('fields.cover')) ?></label>
                    <?php if (!empty($r['cover'])): ?><img class="upload-preview wide" src="<?= url($r['cover']) ?>"
                            alt=""><?php endif; ?>
                    <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp">
                </div>
                <button type="submit" class="btn btn-primary"><?= e(t('dash.save')) ?></button>
            </div>
            <div class="appearance-preview" id="appearancePreview" data-base="<?= url('') ?>">
                <div class="preview-phone" id="previewPhone"
                    style="background: <?= e($r['backgroundColor'] ?? '#FFFDF8') ?>">
                    <div class="preview-cover" id="prevCover"
                        style="background: <?= e($r['primaryColor'] ?? '#173F35') ?>"></div>
                    <div class="preview-logo" id="prevLogo"
                        style="background: <?= e($r['secondaryColor'] ?? '#286B55') ?>">م</div>
                    <div class="preview-name" id="prevName"><?= e($r['name']) ?></div>
                    <div class="preview-items" id="prevItems">
                        <div class="preview-item"><span></span><b>12.5</b></div>
                        <div class="preview-item"><span></span><b>8.0</b></div>
                    </div>
                </div>
                <p class="muted small"><?= e(t('appearance.preview_note')) ?></p>
            </div>
        </div>
    </form>
</div>
