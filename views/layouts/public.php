<?php /** Public restaurant page layout (with full SEO). */
$lang = $lang ?? 'fr';
$dir = $lang === 'ar' ? 'rtl' : 'ltr';

$rName = $r['name'] ?? '';
$desc = trim((string) ($r['description'] ?? ''));
if ($desc === '')
    $desc = t('features.f1d'); // sensible fallback description
$desc = mb_substr($desc, 0, 160);
$cover = !empty($r['cover']) ? url($r['cover']) : url('assets/images/og-image.jpg');
$logo = !empty($r['logo']) ? url($r['logo']) : url('assets/images/favicon.png');
$publicUrl = $publicUrl ?? (new RestaurantService())->publicUrl($r);
$type = $r['type'] ?? 'other';
$city = $r['city'] ?? '';
$address = $r['address'] ?? '';
$phone = preg_replace('/[^0-9+]/', '', (string) ($r['phone'] ?? ''));
// indexable only when published AND plan active
$indexable = !empty($r['published']) && (new RestaurantService())->planActive($r);

$ldTypes = [
    'restaurant' => 'Restaurant', 'cafe' => 'CafeOrCoffeeShop', 'fastfood' => 'FastFoodRestaurant',
    'pizzeria' => 'Restaurant', 'bakery' => 'Bakery', 'pastry' => 'Bakery',
    'tunisian' => 'Restaurant', 'seafood' => 'Restaurant', 'other' => 'Restaurant',
];
$ldType = $ldTypes[$type] ?? 'Restaurant';

$openingHoursSpec = [];
foreach (($r['openingHours'] ?? []) as $day => $h) {
    if (empty($h['enabled']))
        continue;
    foreach ($h['slots'] ?? [] as $slot) {
        $openingHoursSpec[] = $day . '/' . $slot['open'] . '-' . $slot['close'];
    }
}

$ld = [
    '@context' => 'https://schema.org',
    '@type' => $ldType,
    'name' => $rName,
    'url' => $publicUrl,
    'image' => [$cover, $logo],
    'logo' => $logo,
    'description' => $desc,
    'servesCuisine' => t('types.' . $type),
];
if ($address !== '') {
    $ld['address'] = [
        '@type' => 'PostalAddress',
        'streetAddress' => $address,
    ];
    if ($city !== '')
        $ld['address']['addressLocality'] = $city;
    $ld['address']['addressCountry'] = 'TN';
}
if ($phone !== '')
    $ld['telephone'] = $phone;
if ($r['mapsUrl'] ?? '')
    $ld['hasMap'] = $r['mapsUrl'];
if ($openingHoursSpec)
    $ld['openingHoursSpecification'] = [['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $openingHoursSpec]];
if (!empty($r['website']))
    $ld['sameAs'] = array_values(array_filter([$r['website'], $r['facebook'] ?? '', $r['instagram'] ?? '']));
$ld['hasMenu'] = $publicUrl;
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($rName) ?> — <?= e(t('types.' . $type)) ?><?= $city !== '' ? ' à ' . e($city) : '' ?> · <?= e(APP_NAME) ?></title>
    <meta name="description" content="<?= e($desc) ?>">
<?php if ($indexable): ?>
    <meta name="robots" content="index, follow, max-image-preview:large">
<?php else: ?>
    <meta name="robots" content="noindex, nofollow">
<?php endif; ?>
    <link rel="canonical" href="<?= e($publicUrl) ?>">

    <!-- Open Graph -->
    <meta property="og:type" content="restaurant.restaurant">
    <meta property="og:title" content="<?= e($rName) ?>">
    <meta property="og:description" content="<?= e($desc) ?>">
    <meta property="og:url" content="<?= e($publicUrl) ?>">
    <meta property="og:image" content="<?= e($cover) ?>">
    <meta property="og:image:alt" content="<?= e($rName) ?>">
    <meta property="og:site_name" content="<?= e(APP_NAME) ?>">
    <meta property="og:locale" content="<?= e($lang === 'ar' ? 'ar_TN' : ($lang === 'en' ? 'en_US' : 'fr_TN')) ?>">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($rName) ?>">
    <meta name="twitter:description" content="<?= e($desc) ?>">
    <meta name="twitter:image" content="<?= e($cover) ?>">

    <!-- Geo -->
<?php if ($city !== '' || $address !== ''): ?>
    <meta property="business:contact_data:locality" content="<?= e($city ?: $address) ?>">
<?php endif; ?>

    <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

    <link rel="icon" type="image/png" href="/assets/images/favicon.png"  sizes="48x48">
    <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/restaurant.css') ?>">
    <style>
        :root {
            --r-primary:
                <?= e($r['primaryColor'] ?? '#173F35') ?>
            ;
            --r-secondary:
                <?= e($r['secondaryColor'] ?? '#286B55') ?>
            ;
            --r-background:
                <?= e($r['backgroundColor'] ?? '#FFFDF8') ?>
            ;
        }
    </style>
</head>

<body class="pub-restaurant" data-lang="<?= e($lang) ?>">
    <?= $content ?>
    <script src="<?= asset('js/main.js') ?>" defer></script>
    <script src="<?= asset('js/qr.js') ?>" defer></script>
</body>

</html>
