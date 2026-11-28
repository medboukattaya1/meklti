<?php /** Public restaurant page — mobile-first customer view. */ ?>
<div class="pub-cover">
    <?php if (!empty($r['cover'])): ?>
        <img src="<?= url($r['cover']) ?>" alt="<?= e($r['name']) ?>">
    <?php endif; ?>
    <div class="pub-cover-fade"></div>
</div>

<header class="pub-header">
    <div class="container pub-head-inner">
        <div class="pub-logo">
            <?php if (!empty($r['logo'])): ?>
                <img src="<?= url($r['logo']) ?>" alt="<?= e($r['name']) ?>">
            <?php else: ?>
                <span><?= e(mb_substr($r['name'], 0, 1)) ?></span>
            <?php endif; ?>
        </div>
        <div class="pub-title-wrap">
            <h1 class="pub-name"><?= e($r['name']) ?></h1>
            <span class="pub-type"><?= e(t('types.' . ($r['type'] ?? 'other'))) ?></span>
            <span class="pub-status pub-status-<?= e($status['status']) ?>">
                <i></i><?= e($status['text'] ?? ($status['status'] === 'open' ? t('hours.open_now') : t('hours.closed_now'))) ?>
            </span>
        </div>
    </div>
    <?php if (!empty($r['description'])): ?>
        <div class="container">
            <p class="pub-desc"><?= e($r['description']) ?></p>
        </div>
    <?php endif; ?>
</header>

<section class="pub-info">
    <div class="container pub-info-grid">
        <?php if (!empty($r['phone'])): ?>
            <a class="pub-chip" href="tel:<?= e($r['phone']) ?>">📞 <span dir="ltr"><?= e($r['phone']) ?></span></a>
        <?php endif; ?>
        <?php if (!empty($r['whatsapp'])): ?>
            <a class="pub-chip" target="_blank" rel="noopener"
                href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $r['whatsapp'])) ?>">💬 WhatsApp</a>
        <?php endif; ?>
        <?php if (!empty($r['mapsUrl'])): ?>
            <a class="pub-chip" target="_blank" rel="noopener" href="<?= e($r['mapsUrl']) ?>">📍 <?= e(t('pub.map')) ?></a>
        <?php endif; ?>
        <?php if (!empty($r['address'])): ?>
            <span class="pub-chip static">📍 <?= e($r['address']) ?><?= $r['city'] ? ' · ' . e($r['city']) : '' ?></span>
        <?php endif; ?>
        <?php if (!empty($r['website'])): ?>
            <a class="pub-chip" target="_blank" rel="noopener" href="<?= e($r['website']) ?>">🌐
                <?= e(t('pub.website')) ?></a>
        <?php endif; ?>
        <?php if (!empty($r['instagram'])): ?>
            <a class="pub-chip" target="_blank" rel="noopener" href="<?= e($r['instagram']) ?>">📷 Instagram</a>
        <?php endif; ?>
        <?php if (!empty($r['facebook'])): ?>
            <a class="pub-chip" target="_blank" rel="noopener" href="<?= e($r['facebook']) ?>">👍 Facebook</a>
        <?php endif; ?>
    </div>
</section>

<section class="pub-hours">
    <div class="container">
        <details class="hours-details">
            <summary>🕐 <?= e(t('pub.opening_hours')) ?></summary>
            <table class="hours-table">
                <?php foreach (WEEKDAYS as $day):
                    $d = $r['openingHours'][$day] ?? null; ?>
                    <tr>
                        <th><?= e(t('days.' . $day)) ?></th>
                        <td>
                            <?php if (is_array($d) && !empty($d['enabled']) && !empty($d['slots'])): ?>
                                <?php foreach ($d['slots'] as $slot): ?>
                                    <span dir="ltr"><?= e($slot['open']) ?> – <?= e($slot['close']) ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="closed"><?= e(t('hours.closed_today')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </details>
    </div>
</section>

<?php if (empty($menu)): ?>
    <section class="container pub-empty">
        <p><?= e(t('pub.menu_coming_soon')) ?></p>
    </section>
<?php else: ?>
    <nav class="pub-catnav" id="catnav" aria-label="<?= e(t('pub.menu')) ?>">
        <div class="pub-catnav-scroll">
            <?php foreach ($menu as $i => $entry): ?>
                <a class="pub-cattab<?= $i === 0 ? ' active' : '' ?>" href="#cat-<?= e($entry['category']['id']) ?>">
                    <?= e($entry['category']['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <main class="pub-menu">
        <?php foreach ($menu as $entry): ?>
            <section class="pub-section" id="cat-<?= e($entry['category']['id']) ?>">
                <h2 class="pub-cat-title" dir="auto"><?= e($entry['category']['name']) ?></h2>
                <?php if (empty($entry['items'])): ?>
                    <p class="pub-empty-item"><?= e(t('pub.no_items')) ?></p>
                <?php else: ?>
                    <div class="pub-items <?= ($r['menuLayout'] ?? 'cards') === 'list' ? 'pub-items-list' : 'pub-items-cards' ?>">
                        <?php foreach ($entry['items'] as $item): ?>
                            <article class="pub-item<?= empty($item['available']) ? ' unavailable' : '' ?>">
                                <?php if (!empty($item['image'])): ?>
                                    <div class="pub-item-img">
                                        <img src="<?= url($item['image']) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                                        <?php if (!empty($item['featured'])): ?>
                                            <span class="pub-featured">★ <?= e(t('pub.featured')) ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="pub-item-body" dir="auto">
                                    <div class="pub-item-head">
                                        <h3 dir="auto"><?= e($item['name']) ?></h3>
                                        <span class="pub-price"
                                            dir="ltr"><?= format_price($item['price'], $item['currency'] ?? $r['currency']) ?></span>
                                    </div>
                                    <?php if (!empty($r['showDescriptions']) && !empty($item['description'])): ?>
                                        <p class="pub-item-desc" dir="auto"><?= e($item['description']) ?></p>
                                    <?php endif; ?>
                                    <?php if (empty($item['available'])): ?>
                                        <span class="pub-unavailable"><?= e(t('pub.unavailable')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </main>
<?php endif; ?>

<footer class="pub-footer">
    <div class="container pub-footer-inner">
        <p><a href="<?= e($publicUrl) ?>" target="_blank" rel="noopener"><?= e($publicUrl) ?></a></p>
        <p class="powered">Powered by <a href="<?= url('') ?>" target="_blank" rel="noopener"><?= e(APP_NAME) ?></a></p>
    </div>
</footer>