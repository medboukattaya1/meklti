<div class="dash-grid">
    <section class="dash-col-main">
        <div class="card welcome-card">
            <div class="welcome-info">
                <h1><?= e(t('dash.welcome', ['name' => $r['name']])) ?></h1>
                <p class="muted"><?= e($r['slug']) ?> · <span
                        class="badge <?= !empty($r['published']) ? 'badge-green' : 'badge-orange' ?>">
                        <?= !empty($r['published']) ? e(t('dash.published')) : e(t('dash.unpublished')) ?>
                    </span></p>
            </div>
            <div class="welcome-logo">
                <?php if (!empty($r['logo'])): ?>
                    <img src="<?= url($r['logo']) ?>" alt="<?= e($r['name']) ?>">
                <?php else: ?>
                    <span><?= e(mb_substr($r['name'], 0, 1)) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (($r['plan'] ?? '') === 'permanent'): ?>
            <div class="card plan-banner plan-banner-permanent">
                <span class="plan-banner-icon">∞</span>
                <div>
                    <strong><?= e(t('perm.active_title')) ?></strong>
                    <p class="muted small"><?= e(t('perm.active_desc')) ?></p>
                </div>
            </div>
        <?php else: ?>
            <div class="card plan-banner">
                <div>
                    <strong>
                        <?= e(t('perm.banner_title')) ?>
                        <?php if ($planDaysLeft !== null): ?>
                            <span class="badge <?= $planDaysLeft <= 7 ? 'badge-orange' : 'badge-gray' ?>">
                                <?= e(t('admin.plan_days', ['days' => $planDaysLeft])) ?>
                            </span>
                        <?php endif; ?>
                    </strong>
                    <p class="muted small"><?= e(t('perm.banner_desc')) ?></p>
                </div>
                <form method="post" action="<?= url('dashboard/plan/permanent') ?>" class="inline"
                    onsubmit="return confirm('<?= e(t('perm.request_confirm')) ?>');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary">∞ <?= e(t('perm.upgrade_cta')) ?></button>
                </form>
            </div>
        <?php endif; ?>

        <div class="stat-grid">
            <div class="stat-card">
                <span class="stat-value"><?= count($categories) ?></span>
                <span class="stat-label"><?= e(t('dash.categories')) ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-value"><?= count($items) ?></span>
                <span class="stat-label"><?= e(t('dash.items')) ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-value"><?= $completion ?>%</span>
                <span class="stat-label"><?= e(t('dash.completion')) ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-value stat-status-<?= e($status['status']) ?>">
                    <?= $status['status'] === 'open' ? '●' : '○' ?>
                </span>
                <span
                    class="stat-label"><?= $status['text'] ?? ($status['status'] === 'open' ? e(t('hours.open_now')) : e(t('hours.closed_now'))) ?></span>
            </div>
        </div>

        <div class="card">
            <h2><?= e(t('dash.quick_actions')) ?></h2>
            <div class="quick-actions">
                <a class="qa-btn"
                    href="<?= url('dashboard/restaurant') ?>">🏪<span><?= e(t('dash.edit_restaurant')) ?></span></a>
                <a class="qa-btn" href="<?= url('dashboard/menu') ?>">🍽️<span><?= e(t('dash.add_item')) ?></span></a>
                <a class="qa-btn"
                    href="<?= url('dashboard/menu') ?>">📁<span><?= e(t('dash.add_category')) ?></span></a>
                <a class="qa-btn" href="<?= url('dashboard/hours') ?>">🕐<span><?= e(t('nav.hours')) ?></span></a>
                <a class="qa-btn" href="<?= url('dashboard/qr') ?>">📱<span><?= e(t('dash.download_qr')) ?></span></a>
                <a class="qa-btn" href="<?= e($publicUrl) ?>" target="_blank"
                    rel="noopener">👁️<span><?= e(t('dash.preview_page')) ?></span></a>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h2><?= e(t('nav.qr')) ?></h2>
                <a class="btn btn-ghost btn-sm" href="<?= url('dashboard/qr') ?>"><?= e(t('dash.manage')) ?></a>
            </div>
            <div class="qr-preview-row">
                <img src="<?= url('uploads/qr/' . $r['id'] . '.png') ?>" alt="QR" width="140" height="140"
                    class="qr-thumb">
                <div>
                    <p class="muted"><?= e(t('dash.qr_points_to')) ?></p>
                    <code class="pub-url"><?= e($publicUrl) ?></code>
                </div>
            </div>
        </div>
    </section>
</div>