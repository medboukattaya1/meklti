<?php /** Admin → Users: card grid with live search. */
$rIndex = [];
foreach ($restaurants as $r) {
    $rIndex[$r['ownerId']][] = $r;
}
$initial = fn(string $name): string => mb_strtoupper(mb_substr(trim($name) ?: '?', 0, 1));
?>
<div class="card users-page">
    <div class="card-head">
        <h1><?= e(t('admin.users')) ?></h1>
        <span class="badge badge-gray users-count-badge"><?= count($users) ?></span>
    </div>
    <input type="search" id="userSearch" class="users-search" autocomplete="off"
        placeholder="🔍 <?= e(t('admin.search_users')) ?>" aria-label="<?= e(t('admin.search_users')) ?>">
</div>

<div class="users-grid" id="usersGrid">
    <?php foreach ($users as $u):
        $isAdmin = ($u['role'] ?? '') === 'admin';
        $userRestaurants = $rIndex[$u['id']] ?? [];
        $haystack = mb_strtolower($u['name'] . ' ' . $u['email'] . ' ' . implode(' ', array_column($userRestaurants, 'name')));
        ?>
            <div class="card user-card" data-search="<?= e($haystack) ?>">
                <div class="user-card-top">
                    <span class="user-avatar<?= $isAdmin ? ' user-avatar-admin' : '' ?>"><?= e($initial($u['name'])) ?></span>
                    <div class="user-card-id">
                        <strong class="user-card-name"><?= e($u['name']) ?></strong>
                        <span class="user-card-email" dir="ltr"><?= e($u['email']) ?></span>
                    </div>
                    <span
                        class="badge <?= $isAdmin ? 'badge-orange' : 'badge-green' ?>"><?= e($u['role'] ?? 'owner') ?></span>
                </div>

                <?php if ($userRestaurants): ?>
                        <div class="user-card-restaurants">
                            <?php foreach ($userRestaurants as $r): ?>
                                    <a class="user-restaurant-link" href="<?= url('r/' . $r['slug']) ?>" target="_blank"
                                        rel="noopener" title="<?= e(t('admin.view_public_page')) ?>">
                                        🍽️ <?= e($r['name']) ?>
                                        <?php if (empty($r['published'])): ?>
                                                <span class="badge badge-gray">✕</span>
                                        <?php endif; ?>
                                    </a>
                            <?php endforeach; ?>
                        </div>
                <?php endif; ?>

                <div class="user-card-meta">
                    <span class="muted small"><?= e(t('admin.created')) ?>:
                        <strong><?= e(gmdate('Y-m-d', strtotime($u['createdAt'] ?? 'now'))) ?></strong></span>
                </div>

                <?php if (!$isAdmin): ?>
                        <div class="user-card-actions">
                            <button type="button" class="btn btn-ghost btn-sm user-reset-toggle"
                                title="<?= e(t('admin.reset_password_hint')) ?>">🔑 <?= e(t('admin.reset_password')) ?></button>
                            <form method="post" action="<?= url('admin/users/reset-password') ?>"
                                class="user-reset-form" hidden>
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($u['id']) ?>">
                                <input type="password" name="new_password" class="admin-reset-input" minlength="8" required
                                    placeholder="<?= e(t('admin.new_password')) ?>"
                                    title="<?= e(t('admin.reset_password_hint')) ?>">
                                <button type="submit" class="btn btn-primary btn-sm"><?= e(t('dash.save')) ?></button>
                                <button type="button" class="btn btn-ghost btn-sm user-reset-cancel">✕</button>
                            </form>
                            <form method="post" action="<?= url('admin/users/delete') ?>" class="inline push-end"
                                data-confirm="<?= e(t('admin.delete_user_confirm', ['name' => $u['name']])) ?>">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($u['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm"><?= e(t('common.delete')) ?></button>
                            </form>
                        </div>
                <?php endif; ?>
            </div>
    <?php endforeach; ?>
</div>
