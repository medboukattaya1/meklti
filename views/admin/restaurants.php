<div class="card">
    <div class="card-head">
        <h1><?= e(t('admin.restaurants')) ?></h1>
        <input type="search" class="js-row-search users-search"
            data-target="#restaurantsTable tbody tr"
            data-empty="<?= e(t('admin.search_no_result')) ?>"
            placeholder="🔍 <?= e(t('admin.search_restaurants')) ?>"
            aria-label="<?= e(t('admin.search_restaurants')) ?>">
    </div>
    <?php if (empty($restaurants)): ?>
        <p class="muted"><?= e(t('admin.no_restaurants')) ?></p>
    <?php else: ?>
        <table class="data-table" id="restaurantsTable">
            <thead>
                <tr>
                    <th><?= e(t('fields.name')) ?></th>
                    <th><?= e(t('fields.city')) ?></th>
                    <th><?= e(t('admin.owner')) ?></th>
                    <th><?= e(t('dash.status')) ?></th>
                    <th class="table-actions"><?= e(t('common.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php $userIndex = [];
                $svcRestaurants = new RestaurantService();
                foreach ($users as $u) {
                    $userIndex[$u['id']] = $u;
                }
                foreach ($restaurants as $r):
                    $owner = $userIndex[$r['ownerId']] ?? null; ?>
                    <tr data-search="<?= e(mb_strtolower($r['name'] . ' ' . ($r['city'] ?? '') . ' ' . ($owner['name'] ?? '') . ' ' . ($owner['email'] ?? ''))) ?>">
                        <td><?= e($r['name']) ?></td>
                        <td><?= e($r['city'] ?? '—') ?></td>
                        <td><?= e($owner['name'] ?? '—') ?><br><span class="muted small"><?= e($owner['email'] ?? '') ?></span>
                        </td>
                        <td>
                            <span class="badge <?= !empty($r['published']) && $svcRestaurants->planActive($r) ? 'badge-green' : 'badge-gray' ?>"><?= !empty($r['published']) ? e(t('dash.published')) : e(t('dash.unpublished')) ?></span>
<?php $planLeft = $svcRestaurants->planDaysLeft($r); if (($r['plan'] ?? '') === 'permanent'): ?>
                            <div class="muted small plan-info">∞ <?= e(t('admin.plan_permanent')) ?></div>
<?php elseif ($planLeft !== null): ?>
                            <div class="muted small plan-info"><?= e(t('admin.plan_' . ($r['plan'] ?? 'trial'))) ?> · <?= e(t('admin.plan_days', ['days' => $planLeft])) ?></div>
<?php else: ?>
                            <div class="muted small plan-info"><?= e(t('admin.plan_legacy')) ?></div>
<?php endif; ?>
                        </td>
                        <td class="table-actions restaurant-actions">
                            <div class="restaurant-actions-row">
                                <a class="btn btn-ghost btn-sm" href="<?= url('dashboard?restaurant=' . $r['id']) ?>"><?= e(t('nav.my_restaurant')) ?></a>
                                <button type="button" class="btn btn-ghost btn-sm" data-admin-edit-restaurant="<?= e($r['id']) ?>"
                                    data-name="<?= e($r['name']) ?>" data-city="<?= e($r['city'] ?? '') ?>"
                                    data-published="<?= !empty($r['published']) ? '1' : '0' ?>"><?= e(t('common.edit')) ?></button>
                                <form method="post" action="<?= url('admin/restaurants/plan') ?>" class="inline plan-form">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($r['id']) ?>">
                                    <select name="plan" class="plan-select" aria-label="<?= e(t('admin.plan')) ?>">
                                        <option value="trial"<?= ($r['plan'] ?? 'trial') === 'trial' ? ' selected' : '' ?>><?= e(t('admin.plan_trial')) ?></option>
                                        <option value="annual"<?= ($r['plan'] ?? '') === 'annual' ? ' selected' : '' ?>><?= e(t('admin.plan_annual')) ?></option>
                                        <option value="permanent"<?= ($r['plan'] ?? '') === 'permanent' ? ' selected' : '' ?>><?= e(t('admin.plan_permanent')) ?></option>
                                    </select>
                                    <button type="submit" class="btn btn-ghost btn-sm"><?= e(t('admin.plan_update')) ?></button>
                                </form>
                            </div>
                            <div class="restaurant-actions-row">
                                <form method="post" action="<?= url('admin/restaurants/toggle') ?>" class="inline">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($r['id']) ?>">
                                    <button type="submit"
                                        class="btn btn-ghost btn-sm"><?= !empty($r['published']) ? e(t('admin.deactivate')) : e(t('admin.activate')) ?></button>
                                </form>
                                <form method="post" action="<?= url('admin/restaurants/delete') ?>" class="inline"
                                    data-confirm="<?= e(t('admin.delete_confirm', ['name' => $r['name']])) ?>">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($r['id']) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"><?= e(t('common.delete')) ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<dialog class="modal" id="adminRestaurantModal">
    <form method="post" action="<?= url('admin/restaurants/edit') ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="admRId">
        <h2><?= e(t('admin.edit_restaurant')) ?></h2>
        <div class="field"><label><?= e(t('fields.name')) ?></label><input type="text" name="name" id="admRName"
                required></div>
        <div class="field"><label><?= e(t('fields.city')) ?></label><input type="text" name="city" id="admRCity"></div>
        <label class="check-field"><input type="checkbox" name="published" value="1"
                id="admRPublished"><span><?= e(t('settings.published')) ?></span></label>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-close-modal><?= e(t('common.cancel')) ?></button>
            <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
        </div>
    </form>
</dialog>