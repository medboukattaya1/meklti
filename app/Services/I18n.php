<?php
/**
 * I18n — loads translation dictionaries from locales/*.json.
 * Usage: t('key', ['var' => 'x'])
 */
function i18n_locale(): string
{
    static $locale = null;
    if ($locale === null) {
        // Public customer pages render in the restaurant's chosen language.
        if (!empty($GLOBALS['__pub_locale_override'])) {
            $locale = $GLOBALS['__pub_locale_override'];
        } else {
            $locale = $_SESSION['locale'] ?? ($_COOKIE['meklti_locale'] ?? DEFAULT_LOCALE);
        }
        if (!in_array($locale, ['en', 'fr', 'ar'], true))
            $locale = DEFAULT_LOCALE;
    }
    return $locale;
}

function i18n_set_locale(string $locale): void
{
    if (in_array($locale, ['en', 'fr', 'ar'], true)) {
        $_SESSION['locale'] = $locale;
        setcookie('meklti_locale', $locale, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
    }
}

function i18n_dict(?string $locale = null): array
{
    static $cache = [];
    $locale = $locale ?? i18n_locale();
    if (!isset($cache[$locale])) {
        $file = LOCALES_PATH . '/' . $locale . '.json';
        $cache[$locale] = [];
        if (is_readable($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);
            if (is_array($decoded))
                $cache[$locale] = $decoded;
        }
    }
    return $cache[$locale];
}

function t(string $key, array $vars = []): string
{
    $text = i18n_lookup($key) ?? $key;
    foreach ($vars as $k => $v) {
        $text = str_replace(':' . $k, (string) $v, $text);
    }
    return $text;
}

/** Resolve dot-path keys like 'auth.login' in nested dictionaries. */
function i18n_lookup(string $key): ?string
{
    foreach ([i18n_locale(), DEFAULT_LOCALE] as $locale) {
        $dict = i18n_dict($locale);
        $node = $dict;
        $found = true;
        foreach (explode('.', $key) as $part) {
            if (is_array($node) && array_key_exists($part, $node)) {
                $node = $node[$part];
            } else {
                $found = false;
                break;
            }
        }
        if ($found && is_string($node)) {
            return $node;
        }
    }
    return null;
}

/** Brand logo image for the active locale ('' = no image, fall back to text mark). */
function brand_logo(): string
{
    $locale = i18n_locale();
    foreach (['svg', 'png', 'webp', 'jpg'] as $ext) {
        $file = PUBLIC_PATH . '/assets/images/logo-' . $locale . '.' . $ext;
        if (is_file($file))
            return asset('images/logo-' . $locale . '.' . $ext);
    }
    return '';
}

function i18n_dir(): string
{
    return i18n_locale() === 'ar' ? 'rtl' : 'ltr';
}
