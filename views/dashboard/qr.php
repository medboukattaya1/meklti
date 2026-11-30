<?php
$logoData = '';
if (!empty($r['logo'])) {
    $logoFile = PUBLIC_PATH . '/' . ltrim((string) $r['logo'], '/');
    if (is_file($logoFile)) {
        $logoMime = (new finfo(FILEINFO_MIME_TYPE))->file($logoFile) ?: 'image/png';
        $logoData = 'data:' . $logoMime . ';base64,' . base64_encode((string) file_get_contents($logoFile));
    }
}
?>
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
        <div class="field qr-lang-field">
            <label for="qrLanguage"><?= e(t('qr.language')) ?></label>
            <select id="qrLanguage" class="print-lang">
                <option value="ar" dir="rtl">العربية (Tunisien)</option>
                <option value="fr">Français</option>
                <option value="en">English</option>
            </select>
            <p class="muted small"><?= e(t('qr.language_help')) ?></p>
        </div>
        <div class="qr-actions">
            <a class="btn btn-primary" href="<?= url('dashboard/qr/download.png') ?>"><?= e(t('qr.download_png')) ?></a>
            <a class="btn btn-ghost" href="<?= url('dashboard/qr/download.svg') ?>"><?= e(t('qr.download_svg')) ?></a>
            <button type="button" class="btn btn-ghost print-qr"
                data-restaurant-name="<?= e($r['name']) ?>"
                data-restaurant-logo="<?= e($logoData) ?>"
                data-public-url="<?= e($publicUrl) ?>"><?= e(t('qr.print')) ?></button>
        </div>
        <p class="muted small"><?= e(t('qr.permanent_note')) ?></p>
    </div>
</div>
