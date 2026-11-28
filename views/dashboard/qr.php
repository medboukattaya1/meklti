<div class="qr-page">
    <div class="card qr-card">
        <h1><?= e(t('nav.qr')) ?></h1>
        <p class="muted"><?= e(t('qr.help')) ?></p>
        <div class="qr-big-wrap">
            <img class="qr-big" src="<?= url('uploads/qr/' . $r['id'] . '.png') ?>" alt="QR <?= e($r['name']) ?>">
        </div>
        <div class="qr-url-row">
            <code class="pub-url"><?= e($publicUrl) ?></code>
            <button type="button" class="btn btn-ghost btn-sm copy-url"
                data-url="<?= e($publicUrl) ?>"><?= e(t('qr.copy')) ?></button>
        </div>
        <div class="qr-actions">
            <a class="btn btn-primary" href="<?= url('dashboard/qr/download.png') ?>"><?= e(t('qr.download_png')) ?></a>
            <a class="btn btn-ghost" href="<?= url('dashboard/qr/download.svg') ?>"><?= e(t('qr.download_svg')) ?></a>
            <button type="button" class="btn btn-ghost print-qr"><?= e(t('qr.print')) ?></button>
        </div>
        <p class="muted small"><?= e(t('qr.permanent_note')) ?></p>
    </div>
</div>