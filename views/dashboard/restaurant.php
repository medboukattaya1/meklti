<div class="card">
    <h1><?= e(t('dash.restaurant_info')) ?></h1>
    <form method="post" action="<?= url('dashboard/restaurant') ?>" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?>
        <div class="field-row">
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
                        <option value="<?= e($key) ?>" <?= ($r['type'] ?? '') === $key ? ' selected' : '' ?>><?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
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
                        alt="logo"><?php endif; ?>
                <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp">
                <?php if (!empty($errors['logo'])): ?>
                    <p class="field-error"><?= e($errors['logo']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="cover"><?= e(t('fields.cover')) ?></label>
                <?php if (!empty($r['cover'])): ?><img class="upload-preview wide" src="<?= url($r['cover']) ?>"
                        alt="cover"><?php endif; ?>
                <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp">
                <?php if (!empty($errors['cover'])): ?>
                    <p class="field-error"><?= e($errors['cover']) ?></p><?php endif; ?>
            </div>
        </div>

        <h2><?= e(t('dash.contact_section')) ?></h2>
        <div class="field-row">
            <div class="field">
                <label for="phone"><?= e(t('fields.phone')) ?></label>
                <input type="tel" id="phone" name="phone" value="<?= e($r['phone'] ?? '') ?>" dir="ltr">
                <?php if (!empty($errors['phone'])): ?>
                    <p class="field-error"><?= e($errors['phone']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="whatsapp"><?= e(t('fields.whatsapp')) ?></label>
                <input type="tel" id="whatsapp" name="whatsapp" value="<?= e($r['whatsapp'] ?? '') ?>" dir="ltr">
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="email"><?= e(t('fields.email')) ?></label>
                <input type="email" id="email" name="email" value="<?= e($r['email'] ?? '') ?>">
                <?php if (!empty($errors['email'])): ?>
                    <p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="website"><?= e(t('fields.website')) ?></label>
                <input type="url" id="website" name="website" value="<?= e($r['website'] ?? '') ?>" dir="ltr">
                <?php if (!empty($errors['website'])): ?>
                    <p class="field-error"><?= e($errors['website']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="facebook"><?= e(t('fields.facebook')) ?></label>
                <input type="url" id="facebook" name="facebook" value="<?= e($r['facebook'] ?? '') ?>" dir="ltr">
            </div>
            <div class="field">
                <label for="instagram"><?= e(t('fields.instagram')) ?></label>
                <input type="url" id="instagram" name="instagram" value="<?= e($r['instagram'] ?? '') ?>" dir="ltr">
            </div>
        </div>

        <h2><?= e(t('dash.location_section')) ?></h2>
        <div class="field-row">
            <div class="field">
                <label for="city"><?= e(t('fields.city')) ?></label>
                <input type="text" id="city" name="city" value="<?= e($r['city'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="mapsUrl"><?= e(t('fields.maps_url')) ?></label>
                <input type="url" id="mapsUrl" name="mapsUrl" value="<?= e($r['mapsUrl'] ?? '') ?>" dir="ltr">
                <?php if (!empty($errors['mapsUrl'])): ?>
                    <p class="field-error"><?= e($errors['mapsUrl']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="field">
            <label for="address"><?= e(t('fields.address')) ?></label>
            <input type="text" id="address" name="address" value="<?= e($r['address'] ?? '') ?>">
        </div>

        <button type="submit" class="btn btn-primary"><?= e(t('dash.save')) ?></button>
    </form>
</div>