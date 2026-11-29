<article class="page-static">
    <div class="container narrow center">
        <h1>500 — <?= e(t('errors.500_title')) ?></h1>
        <p><?= e(t('errors.500_desc')) ?></p>
        <a class="btn btn-primary" href="<?= url('') ?>"><?= e(t('nav.home')) ?></a>
        <?php
        // TEMPORARY DEBUG: shows the real error when ?debug=<DIAG_KEY> is in the URL.
        // The router passes the exception as $e. Remove this block once fixed.
        $__diagKey = getenv('DIAG_KEY') ?: 'CHANGEME';
        if (isset($e) && $e instanceof Throwable) {
            $__got = (string) ($_GET['debug'] ?? '');
            if ($__got !== '' && hash_equals($__diagKey, $__got)) {
                echo '<pre style="text-align:left;white-space:pre-wrap;overflow:auto;background:#f6f4ef;border:1px solid #ddd;border-radius:8px;padding:12px;font-size:13px">'
                    . e($e->getMessage() . "\n@ " . $e->getFile() . ':' . $e->getLine() . "\n\n"
                        . $e->getTraceAsString()) . '</pre>';
            }
        }
        ?>
    </div>
</article>
