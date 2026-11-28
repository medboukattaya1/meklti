<?php
/** URL + general helpers. */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function current_path(): string
{
    return trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/', '/');
}

function slugify(string $text): string
{
    $text = trim(mb_strtolower($text));
    $t = transliterate_fr($text);
    $t = preg_replace('/[^a-z0-9\x{0600}-\x{06FF}]+/u', '-', $t);
    $t = trim($t, '-');
    return $t !== '' ? $t : 'restaurant';
}

function transliterate_fr(string $text): string
{
    $map = [
        'à' => 'a',
        'á' => 'a',
        'â' => 'a',
        'ä' => 'a',
        'ã' => 'a',
        'è' => 'e',
        'é' => 'e',
        'ê' => 'e',
        'ë' => 'e',
        'ì' => 'i',
        'í' => 'i',
        'î' => 'i',
        'ï' => 'i',
        'ò' => 'o',
        'ó' => 'o',
        'ô' => 'o',
        'ö' => 'o',
        'õ' => 'o',
        'ù' => 'u',
        'ú' => 'u',
        'û' => 'u',
        'ü' => 'u',
        'ç' => 'c',
        'ñ' => 'n',
        'œ' => 'oe',
        'æ' => 'ae',
        'ý' => 'y',
        'ÿ' => 'y',
    ];
    return strtr($text, $map);
}

function random_token(int $length = 32): string
{
    return bin2hex(random_bytes($length));
}

function uid(string $prefix): string
{
    return $prefix . '_' . bin2hex(random_bytes(8));
}

function format_price($price, string $currency): string
{
    $p = number_format((float) $price, 2, '.', '');
    $p = rtrim(rtrim($p, '0'), '.');
    return $p . ' ' . e($currency);
}
