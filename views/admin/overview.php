<div class="stat-grid">
    <div class="stat-card"><span class="stat-value"><?= count($owners) ?></span><span
            class="stat-label"><?= e(t('admin.owners')) ?></span></div>
    <div class="stat-card"><span class="stat-value"><?= count($restaurants) ?></span><span
            class="stat-label"><?= e(t('admin.restaurants')) ?></span></div>
    <div class="stat-card"><span
            class="stat-value"><?= count(array_filter($invitations, fn($i) => ($i['status'] ?? '') === 'pending')) ?></span><span
            class="stat-label"><?= e(t('admin.pending_invitations')) ?></span></div>
    <div class="stat-card"><span class="stat-value"><?= (int) $visitToday ?></span><span
            class="stat-label"><?= e(t('admin.visits_today')) ?></span></div>
    <div class="stat-card"><span class="stat-value"><?= (int) $visitTotal ?></span><span
            class="stat-label"><?= e(t('admin.visits_total')) ?></span></div>
</div>

<div class="card">
    <div class="card-head">
        <h2><?= e(t('admin.visits_week')) ?></h2>
    </div>
    <div class="visit-chart">
        <?php $maxVisits = max(1, max($visitChart)); ?>
        <?php foreach ($visitChart as $day => $n): ?>
            <div class="visit-bar-col">
                <div class="visit-bar" style="height: <?= max(4, (int) round($n / $maxVisits * 100)) ?>%"
                    title="<?= e($day) ?>: <?= (int) $n ?>">
                    <span class="visit-bar-n"><?= (int) $n ?></span>
                </div>
                <span class="visit-bar-day"><?= e(gmdate('d/m', strtotime($day))) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2><?= e(t('admin.visits_top')) ?></h2>
    </div>
    <?php if (empty($visitTop)): ?>
        <p class="muted"><?= e(t('admin.no_visits')) ?></p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= e(t('fields.name')) ?></th>
                    <th><?= e(t('fields.public_url')) ?></th>
                    <th><?= e(t('admin.visits_total')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($visitTop as $v): ?>
                    <tr>
                        <td><?= e($restaurantNames[$v['restaurant_id']] ?? '—') ?></td>
                        <td><a href="<?= url($v['path']) ?>" target="_blank" rel="noopener">/<?= e($v['path']) ?></a></td>
                        <td><?= (int) $v['n'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<div class="card">
    <div class="card-head">
        <h2><?= e(t('admin.latest_restaurants')) ?></h2>
        <a class="btn btn-ghost btn-sm" href="<?= url('admin/restaurants') ?>"><?= e(t('dash.manage')) ?></a>
    </div>
    <?php if (empty($restaurants)): ?>
        <p class="muted"><?= e(t('admin.no_restaurants')) ?></p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= e(t('fields.name')) ?></th>
                    <th><?= e(t('fields.city')) ?></th>
                    <th><?= e(t('dash.status')) ?></th>
                    <th><?= e(t('fields.public_url')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($restaurants, 0, 8) as $r): ?>
                    <tr>
                        <td><?= e($r['name']) ?></td>
                        <td><?= e($r['city'] ?? '—') ?></td>
                        <td><span
                                class="badge <?= !empty($r['published']) ? 'badge-green' : 'badge-gray' ?>"><?= !empty($r['published']) ? e(t('dash.published')) : e(t('dash.unpublished')) ?></span>
                        </td>
                        <td><a href="<?= url('r/' . $r['slug']) ?>" target="_blank" rel="noopener">/r/<?= e($r['slug']) ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<div class="card">
    <div class="card-head">
        <h2><?= e(t('admin.invitations')) ?></h2>
        <a class="btn btn-primary btn-sm" href="<?= url('admin/invitations') ?>">+
            <?= e(t('admin.new_invitation')) ?></a>
    </div>
    <?php if (empty($invitations)): ?>
        <p class="muted"><?= e(t('admin.no_invitations')) ?></p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= e(t('fields.email')) ?></th>
                    <th><?= e(t('admin.status')) ?></th>
                    <th><?= e(t('admin.expires')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($invitations, 0, 8) as $inv):
                    $st = (new InvitationService())->statusOf($inv); ?>
                    <tr>
                        <td><?= e($inv['email'] ?: '—') ?></td>
                        <td><span
                                class="badge badge-<?= ['pending' => 'orange', 'used' => 'green', 'expired' => 'gray', 'revoked' => 'gray'][$st] ?>"><?= e(t('invitation.status_' . $st)) ?></span>
                        </td>
                        <td><?= e(gmdate('Y-m-d', strtotime($inv['expiresAt']))) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>