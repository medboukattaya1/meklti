<?php /** Menu management — categories + items with modal forms. */ ?>
<div class="card">
    <div class="card-head">
        <h1><?= e(t('nav.menu')) ?></h1>
        <button type="button" class="btn btn-primary" data-modal="categoryModal">+
            <?= e(t('menu.add_category')) ?></button>
    </div>

    <input type="search" id="menuSearch" class="users-search" autocomplete="off"
        placeholder="🔍 <?= e(t('menu.search_items')) ?>" aria-label="<?= e(t('menu.search_items')) ?>"
        style="margin-bottom: 1rem;">

    <?php if (empty($categories)): ?>
        <div class="empty-state">
            <span class="empty-icon">🍽️</span>
            <h2><?= e(t('menu.empty_title')) ?></h2>
            <p><?= e(t('menu.empty_desc')) ?></p>
            <button type="button" class="btn btn-primary"
                data-modal="categoryModal"><?= e(t('menu.add_category')) ?></button>
        </div>
    <?php else: ?>
        <div class="menu-columns" id="menuColumns">
            <?php foreach ($categories as $cat): ?>
                <?php
                $catHay = mb_strtolower($cat['name'] . ' ' . implode(' ', array_column($grouped[$cat['id']] ?? [], 'name')) . ' ' . implode(' ', array_column($grouped[$cat['id']] ?? [], 'description')));
                ?>
                <section class="menu-cat" data-id="<?= e($cat['id']) ?>" data-search="<?= e($catHay) ?>">
                    <div class="menu-cat-head">
                        <span class="drag-handle" title="<?= e(t('menu.drag')) ?>">⠿</span>
                        <h2 class="<?= empty($cat['active']) ? 'inactive' : '' ?>"><?= e($cat['name']) ?></h2>
                        <div class="menu-cat-actions">
                            <button type="button" class="btn btn-ghost btn-sm" data-edit-category="<?= e($cat['id']) ?>"
                                data-name="<?= e($cat['name']) ?>"
                                data-active="<?= !empty($cat['active']) ? '1' : '0' ?>"><?= e(t('common.edit')) ?></button>
                            <button type="button" class="btn btn-danger btn-sm" data-delete-category="<?= e($cat['id']) ?>"
                                data-name="<?= e($cat['name']) ?>"><?= e(t('common.delete')) ?></button>
                            <button type="button" class="btn btn-ghost btn-sm" data-add-item="<?= e($cat['id']) ?>">+</button>
                        </div>
                    </div>
                    <?php if (empty($grouped[$cat['id']])): ?>
                        <p class="muted small"><?= e(t('menu.no_items_in_category')) ?></p>
                    <?php else: ?>
                        <div class="menu-items" data-category="<?= e($cat['id']) ?>">
                            <?php foreach ($grouped[$cat['id']] as $item): ?>
                                <article class="menu-item" data-id="<?= e($item['id']) ?>"
                                    data-search="<?= e(mb_strtolower($item['name'] . ' ' . ($item['description'] ?? ''))) ?>">
                                    <span class="drag-handle" title="<?= e(t('menu.drag')) ?>">⠿</span>
                                    <?php if (!empty($item['image'])): ?>
                                        <img class="menu-item-img" src="<?= url($item['image']) ?>" alt="">
                                    <?php else: ?>
                                        <span class="menu-item-img placeholder">🍽️</span>
                                    <?php endif; ?>
                                    <div class="menu-item-info">
                                        <strong><?= e($item['name']) ?></strong>
                                        <?php if (!empty($item['description'])): ?>
                                            <p class="muted small"><?= e($item['description']) ?></p><?php endif; ?>
                                        <span class="menu-item-price"
                                            dir="ltr"><?= format_price($item['price'], $item['currency']) ?></span>
                                        <div class="menu-item-tags">
                                            <?php if (!empty($item['featured'])): ?><span
                                                    class="badge badge-orange">★</span><?php endif; ?>
                                            <span class="badge <?= !empty($item['available']) ? 'badge-green' : 'badge-gray' ?>">
                                                <?= !empty($item['available']) ? e(t('menu.available')) : e(t('menu.unavailable')) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="menu-item-actions">
                                        <button type="button" class="btn btn-ghost btn-sm"
                                            data-toggle-item="<?= e($item['id']) ?>"><?= !empty($item['available']) ? '🚫' : '✔️' ?></button>
                                        <button type="button" class="btn btn-ghost btn-sm"
                                            data-edit-item="<?= e($item['id']) ?>"><?= e(t('common.edit')) ?></button>
                                        <button type="button" class="btn btn-danger btn-sm"
                                            data-delete-item="<?= e($item['id']) ?>"><?= e(t('common.delete')) ?></button>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php /* ---------- modals ---------- */ ?>
<dialog class="modal" id="categoryModal">
    <form method="post" action="<?= url('dashboard/menu/category/add') ?>" class="form">
        <?= csrf_field() ?>
        <h2 id="categoryModalTitle"><?= e(t('menu.add_category')) ?></h2>
        <div class="field">
            <label for="catName"><?= e(t('fields.category_name')) ?></label>
            <input type="text" id="catName" name="name" required>
        </div>
        <label class="check-field" id="catActiveWrap">
            <input type="checkbox" name="active" value="1" checked>
            <span><?= e(t('menu.active')) ?></span>
        </label>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-close-modal><?= e(t('common.cancel')) ?></button>
            <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
        </div>
    </form>
</dialog>

<dialog class="modal" id="itemModal">
    <form method="post" action="<?= url('dashboard/menu/item/add') ?>" enctype="multipart/form-data" class="form"
        id="itemForm">
        <?= csrf_field() ?>
        <h2 id="itemModalTitle"><?= e(t('menu.add_item')) ?></h2>
        <div class="field">
            <label for="itemName"><?= e(t('fields.item_name')) ?></label>
            <input type="text" id="itemName" name="name" required>
        </div>
        <div class="field">
            <label for="itemCategory"><?= e(t('fields.category')) ?></label>
            <select id="itemCategory" name="categoryId">
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['id']) ?>"><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="itemDesc"><?= e(t('fields.description')) ?></label>
            <textarea id="itemDesc" name="description" rows="2"></textarea>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="itemPrice"><?= e(t('fields.price')) ?></label>
                <input type="number" id="itemPrice" name="price" min="0" step="0.001" required dir="ltr">
            </div>
            <div class="field">
                <label for="itemImage"><?= e(t('fields.image')) ?></label>
                <input type="file" id="itemImage" name="image" accept="image/jpeg,image/png,image/webp">
            </div>
        </div>
        <div class="field-row checks">
            <label class="check-field">
                <input type="checkbox" name="available" value="1" checked>
                <span><?= e(t('menu.available')) ?></span>
            </label>
            <label class="check-field">
                <input type="checkbox" name="featured" value="1">
                <span><?= e(t('menu.featured')) ?></span>
            </label>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-close-modal><?= e(t('common.cancel')) ?></button>
            <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
        </div>
    </form>
</dialog>

<dialog class="modal" id="confirmModal">
    <div class="form">
        <h2 id="confirmTitle"><?= e(t('common.confirm')) ?></h2>
        <p id="confirmText"></p>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-close-modal><?= e(t('common.cancel')) ?></button>
            <button type="button" class="btn btn-danger" id="confirmYes"><?= e(t('common.delete')) ?></button>
        </div>
    </div>
</dialog>