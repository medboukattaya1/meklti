<?php /** Public restaurant page — mobile-first customer view. */ ?>
<div class="pub-cover<?= empty($r['cover']) ? ' pub-cover-placeholder' : '' ?>">
    <?php if (!empty($r['cover'])): ?>
        <img src="<?= url($r['cover']) ?>" alt="<?= e($r['name']) ?>">
    <?php else: ?>
        <div class="pub-cover-placeholder-content" aria-hidden="true">
            <span class="pub-cover-placeholder-mark">م</span>
            <span><?= e(APP_NAME_AR) ?></span>
        </div>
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
            <a class="pub-chip" href="tel:<?= e($r['phone']) ?>"><span class="pub-chip-icon" aria-hidden="true">☎</span> <span dir="ltr"><?= e($r['phone']) ?></span></a>
        <?php endif; ?>
        <?php if (!empty($r['whatsapp'])): ?>
            <a class="pub-chip" target="_blank" rel="noopener"
                href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $r['whatsapp'])) ?>"><svg class="pub-chip-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 19l1.2-3A8 8 0 1 1 8 18.2L5 19Z" fill="none" stroke="currentColor" stroke-width="2"/><path d="M9.3 8.5c.3-.4.7-.4 1-.1l1.1 1.2c.3.3.3.6.1.9l-.5.6c.6 1 1.3 1.6 2.4 2.1l.5-.5c.3-.3.6-.3.9-.1l1.2.8c.4.3.4.7.1 1.1-.5.7-1.2 1-2 .8-2.7-.7-5-3-5.8-5.7-.2-.4 0-.8.4-1.1Z" fill="currentColor"/></svg> WhatsApp</a>
        <?php endif; ?>
        <?php if (!empty($r['mapsUrl'])): ?>
            <a class="pub-chip" target="_blank" rel="noopener" href="<?= e($r['mapsUrl']) ?>"><span class="pub-chip-icon" aria-hidden="true">⌖</span> <?= e(t('pub.map')) ?></a>
        <?php endif; ?>
        <?php if (!empty($r['address'])): ?>
            <span class="pub-chip static"><span class="pub-chip-icon" aria-hidden="true">⌖</span> <?= e($r['address']) ?><?= $r['city'] ? ' · ' . e($r['city']) : '' ?></span>
        <?php endif; ?>
        <?php if (!empty($r['website'])): ?>
            <a class="pub-chip" target="_blank" rel="noopener" href="<?= e($r['website']) ?>"><span class="pub-chip-icon" aria-hidden="true">↗</span>
                <?= e(t('pub.website')) ?></a>
        <?php endif; ?>
        <?php if (!empty($r['instagram'])): ?>
            <a class="pub-chip" target="_blank" rel="noopener" href="<?= e($r['instagram']) ?>"><svg class="pub-chip-icon" aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg> Instagram</a>
        <?php endif; ?>
        <?php if (!empty($r['facebook'])): ?>
            <a class="pub-chip" target="_blank" rel="noopener" href="<?= e($r['facebook']) ?>"><svg class="pub-chip-icon" aria-hidden="true" viewBox="0 0 24 24"><path fill="currentColor" d="M14 8h3V4h-3c-3.3 0-5 1.9-5 5v2H6v4h3v5h4v-5h3.2l.8-4H13V9c0-.7.3-1 1-1Z"/></svg> Facebook</a>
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
                <a id="tab-<?= e($entry['category']['id']) ?>" class="pub-cattab<?= $i === 0 ? ' active' : '' ?>" href="#cat-<?= e($entry['category']['id']) ?>"
                    role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
                    aria-controls="cat-<?= e($entry['category']['id']) ?>">
                    <?= e($entry['category']['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <main class="pub-menu">
        <?php foreach ($menu as $entry): ?>
            <section class="pub-section" id="cat-<?= e($entry['category']['id']) ?>" role="tabpanel"
                aria-labelledby="tab-<?= e($entry['category']['id']) ?>">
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
