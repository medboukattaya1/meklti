<div class="card">
    <div class="card-head">
        <h1><?= e(t('admin.messages')) ?></h1>
        <span class="muted"><?= count($messages) ?></span>
    </div>
    <?php if (empty($messages)): ?>
            <p class="muted"><?= e(t('admin.no_messages')) ?></p>
    <?php else: ?>
            <input type="search" class="js-row-search users-search"
                data-target="#messagesTable tbody tr"
                data-empty="<?= e(t('admin.search_no_result')) ?>"
                placeholder="🔍 <?= e(t('admin.search_messages')) ?>"
                aria-label="<?= e(t('admin.search_messages')) ?>"
                style="margin-bottom: 0.75rem;">
            <table class="data-table" id="messagesTable">
                <thead>
                    <tr>
                        <th><?= e(t('contact.name')) ?></th>
                        <th><?= e(t('fields.email')) ?></th>
                        <th><?= e(t('contact.subject')) ?></th>
                        <th><?= e(t('contact.message')) ?></th>
                        <th><?= e(t('admin.created')) ?></th>
                        <th class="table-actions"><?= e(t('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $m): ?>
                            <tr data-search="<?= e(mb_strtolower(($m['name'] ?? '') . ' ' . ($m['email'] ?? '') . ' ' . ($m['subject'] ?? '') . ' ' . ($m['message'] ?? ''))) ?>">
                                <td><?= e($m['name'] ?? '—') ?></td>
                                <td><a href="mailto:<?= e($m['email'] ?? '') ?>"><?= e($m['email'] ?? '—') ?></a></td>
                                <td><?= e($m['subject'] ?: '—') ?></td>
                                <td class="msg-body"><?= nl2br(e(mb_strimwidth($m['message'] ?? '', 0, 140, '…'))) ?></td>
                                <td><?= e(gmdate('Y-m-d H:i', strtotime($m['createdAt'] ?? 'now'))) ?> UTC</td>
                                <td class="table-actions">
                                    <form method="post" action="<?= url('admin/messages/delete') ?>" class="inline"
                                        data-confirm="<?= e(t('common.delete')) ?>?">
                                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($m['id']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"><?= e(t('common.delete')) ?></button>
                                    </form>
                                </td>
                            </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
    <?php endif; ?>
</div>
