<?php /** Landing page layout (public marketing). */ ?>
<!DOCTYPE html>
<html lang="<?= e(i18n_locale()) ?>" dir="<?= e(i18n_dir()) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Créez votre menu digital pour restaurant en Tunisie. Générez votre QR code, partagez votre carte en ligne et permettez à vos clients de consulter votre menu facilement.">
    <meta name="keywords" content="menu digital tunisie, menu QR code, restaurant tunisie, carte restaurant en ligne">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="https://meklti.tn/">

    <meta property="og:title" content="Meklti - Votre Menu Digital">
    <meta property="og:description" content="Créez votre menu digital et simplifiez l'expérience de vos clients.">
    <meta property="og:url" content="https://meklti.tn/">
    <meta property="og:type" content="website">
    <meta property="og:image" content="https://meklti.tn/assets/images/og-image.jpg">

    <title>Meklti - Menu Digital QR Code pour Restaurants en Tunisie</title>
    <link rel="icon" type="image/png" href="/assets/images/favicon.png"  sizes="48x48">
    <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/landing.css') ?>">

    <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": "Meklti",
  "url": "https://meklti.tn/",
  "description": "Créez votre menu digital et partagez-le avec vos clients grâce à un QR code.",
  "logo": "https://meklti.tn/public/assets/images/logo-fr.png"
}
</script>
</head>

<body class="landing<?= i18n_dir() === 'rtl' ? ' rtl' : '' ?>">
    <?php $__flash = flash(); ?>
    <div id="toasts" class="toasts" aria-live="polite" aria-atomic="true">
        <?php if ($__flash): ?>
            <div class="toast toast-<?= e($__flash['type']) ?>" role="status"><?= e($__flash['message']) ?></div>
        <?php endif; ?>
    </div>
    <?= View::partial('partials/landing_header'); ?>
    <?= $content ?>
    <?= View::partial('partials/footer'); ?>
    <a class="wa-float" href="https://wa.me/<?= e(CONTACT_WHATSAPP) ?>" target="_blank" rel="noopener"
        aria-label="WhatsApp">
        <svg width="28" height="28" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M5 19l1.2-3A8 8 0 1 1 8 18.2L5 19Z" fill="none" stroke="currentColor" stroke-width="2"/>
            <path d="M9.3 8.5c.3-.4.7-.4 1-.1l1.1 1.2c.3.3.3.6.1.9l-.5.6c.6 1 1.3 1.6 2.4 2.1l.5-.5c.3-.3.6-.3.9-.1l1.2.8c.4.3.4.7.1 1.1-.5.7-1.2 1-2 .8-2.7-.7-5-3-5.8-5.7-.2-.4 0-.8.4-1.1Z" fill="currentColor"/>
        </svg>
    </a>
    <script src="<?= asset('js/main.js') ?>" defer></script>
    <script src="<?= asset('js/notifications.js') ?>" defer></script>
</body>

</html>
