<div class="qr-final">
    <h2><?= e(t('onb.qr_ready')) ?></h2>
    <img class="qr-big" src="<?= url('uploads/qr/' . $r['id'] . '.png') ?>" alt="QR">
    <code class="pub-url"><?= e($publicUrl) ?></code>
    <div class="qr-actions">
        <a class="btn btn-primary" href="<?= url('dashboard/qr/download.png') ?>"><?= e(t('qr.download_png')) ?></a>
        <a class="btn btn-ghost" href="<?= url('dashboard/qr/download.svg') ?>"><?= e(t('qr.download_svg')) ?></a>
        <button type="button" class="btn btn-ghost print-qr"><?= e(t('qr.print')) ?></button>
        <button type="button" class="btn btn-ghost copy-url"
            data-url="<?= e($publicUrl) ?>"><?= e(t('qr.copy')) ?></button>
    </div>
    <form method="post" action="<?= url('onboarding/finish') ?>" class="onb-actions">
        <?= csrf_field() ?>
        <a class="btn btn-ghost btn-lg" href="<?= url('onboarding/step/5') ?>"><?= e(t('onb.back')) ?></a>
        <button type="submit" class="btn btn-primary btn-lg"><?= e(t('onb.go_dashboard')) ?></button>
    </form>
</div>