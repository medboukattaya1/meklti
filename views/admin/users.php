<div class="card">
    <h1><?= e(t('admin.users')) ?></h1>
    <table class="data-table">
        <thead>
            <tr>
                <th><?= e(t('fields.full_name')) ?></th>
                <th><?= e(t('fields.email')) ?></th>
                <th><?= e(t('admin.role')) ?></th>
                <th><?= e(t('admin.created')) ?></th>
                <th class="table-actions"></th>
            </tr>
        </thead>
        <tbody>
            <?php $rIndex = [];
            foreach ($restaurants as $r) {
                $rIndex[$r['ownerId']][] = $r;
            }
            foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span
                            class="badge <?= ($u['role'] ?? '') === 'admin' ? 'badge-orange' : 'badge-gray' ?>"><?= e($u['role'] ?? 'owner') ?></span>
                    </td>
                    <td><?= e(gmdate('Y-m-d', strtotime($u['createdAt'] ?? 'now'))) ?></td>
                    <td class="table-actions">
                        <?php foreach ($rIndex[$u['id']] ?? [] as $r): ?>
                            <a class="muted small" href="<?= url('r/' . $r['slug']) ?>" target="_blank"
                                rel="noopener">/r/<?= e($r['slug']) ?></a>
                        <?php endforeach; ?>
                        <?php if (($u['role'] ?? '') !== 'admin'): ?>
                            <form method="post" action="<?= url('admin/users/delete') ?>" class="inline"
                                data-confirm="<?= e(t('admin.delete_user_confirm', ['name' => $u['name']])) ?>">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($u['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm"><?= e(t('common.delete')) ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>