<div class="card">
    <div class="card-head">
        <h1><?= e(t('admin.new_invitation')) ?></h1>
    </div>
    <form method="post" action="<?= url('admin/invitations/create') ?>" class="form inline-form">
        <?= csrf_field() ?>
        <div class="field">
            <label for="email"><?= e(t('fields.email')) ?> <span  class="muted"></span></label>
            <input type="email" id="email" name="email" required placeholder="owner@example.com">
        </div>
        <div class="field">
            <label for="restaurantName"><?= e(t('fields.restaurant_name')) ?> <span
                    class="muted">(<?= e(t('common.optional')) ?>)</span></label>
            <input type="text" id="restaurantName" name="restaurantName" placeholder="Le Gourmet">
        </div>
        <button type="submit" class="btn btn-primary"><?= e(t('admin.generate')) ?></button>
    </form>
</div>

<?php if (!empty($_SESSION['last_invitation_link'])): ?>
    <div class="card highlight-card">
        <h2><?= e(t('admin.link_ready')) ?></h2>
        <div class="qr-url-row">
            <code class="pub-url" id="inviteLink"><?= e($_SESSION['last_invitation_link']) ?></code>
            <button type="button" class="btn btn-primary btn-sm copy-url"
                data-url="<?= e($_SESSION['last_invitation_link']) ?>"><?= e(t('qr.copy')) ?></button>
        </div>
        <?php unset($_SESSION['last_invitation_link']); ?>
    </div>
<?php endif; ?>

<div class="card">
    <?php if (!empty($invitations)): ?>
        <input type="search" class="js-row-search users-search"
            data-target="#invitationsTable tbody tr"
            data-empty="<?= e(t('admin.search_no_result')) ?>"
            placeholder="🔍 <?= e(t('admin.search_invitations')) ?>"
            aria-label="<?= e(t('admin.search_invitations')) ?>"
            style="margin-bottom: 0.75rem;">
    <?php endif; ?>
    <?php if (empty($invitations)): ?>
        <p class="muted"><?= e(t('admin.no_invitations')) ?></p>
    <?php else: ?>
        <table class="data-table" id="invitationsTable">
            <thead>
                <tr>
                    <th><?= e(t('fields.email')) ?></th>
                    <th><?= e(t('fields.restaurant_name')) ?></th>
                    <th><?= e(t('admin.status')) ?></th>
                    <th><?= e(t('admin.created')) ?></th>
                    <th><?= e(t('admin.expires')) ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($invitations as $inv):
                    $svc = new InvitationService();
                    $st = $svc->statusOf($inv);
                    $link = $svc->linkFor($inv);
                    ?>
                    <tr data-search="<?= e(mb_strtolower(($inv['email'] ?? '') . ' ' . ($inv['restaurantName'] ?? '') . ' ' . $st . ' ' . ($inv['token'] ?? ''))) ?>">
                        <td><?= e($inv['email'] ?: '—') ?></td>
                        <td><?= e($inv['restaurantName'] ?: '—') ?></td>
                        <td><span
                                class="badge badge-<?= ['pending' => 'orange', 'used' => 'green', 'expired' => 'gray', 'revoked' => 'gray'][$st] ?>"><?= e(t('invitation.status_' . $st)) ?></span>
                        </td>
                        <td><?= e(gmdate('Y-m-d', strtotime($inv['createdAt']))) ?></td>
                        <td><?= e(gmdate('Y-m-d', strtotime($inv['expiresAt']))) ?></td>
                        <td class="table-actions">
                            <?php if ($st === 'pending'): ?>
                                <button type="button" class="btn btn-ghost btn-sm copy-url"
                                    data-url="<?= e($link) ?>"><?= e(t('admin.copy_link')) ?></button>
                                <form method="post" action="<?= url('admin/invitations/revoke') ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($inv['id']) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"><?= e(t('admin.revoke')) ?></button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= url('admin/invitations/delete') ?>" class="inline"
                                onsubmit="return confirm('<?= e(t('admin.invitation_delete_confirm')) ?>');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($inv['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm"
                                    title="<?= e(t('admin.delete')) ?>">🗑</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>