<?php
/**
 * Lightweight free captcha: a simple arithmetic challenge.
 * The expected answer travels as an HMAC-signed token (timestamped),
 * so bots can't forge it and it expires after a few minutes.
 */

const CAPTCHA_TTL = 600; // seconds
const CAPTCHA_SECRET_KEY = 'meklti_captcha_v1'; // per-app pepper; combine with session for uniqueness

function captcha_secret(): string
{
    return hash('sha256', CAPTCHA_SECRET_KEY . '|' . session_id());
}

function captcha_sign(string $answer, int $expires): string
{
    return hash_hmac('sha256', $answer . '|' . $expires, captcha_secret());
}

/** Generate a challenge; returns [question string, signed answer token]. */
function captcha_challenge(): array
{
    $a = random_int(2, 9);
    $b = random_int(2, 9);
    switch (random_int(0, 1)) {
        case 0:
            $q = "$a + $b";
            $answer = (string) ($a + $b);
            break;
        default:
            if ($b > $a)
                [$a, $b] = [$b, $a];
            $q = "$a − $b";
            $answer = (string) ($a - $b);
    }
    $expires = time() + CAPTCHA_TTL;
    $token = $expires . ':' . captcha_sign($answer, $expires);
    return [$q, $token];
}

/** Validate a submitted answer against the signed token. */
function captcha_verify(?string $input, ?string $token): bool
{
    if ($input === null || $token === null || !str_contains($token, ':'))
        return false;
    [$expires, $sig] = explode(':', $token, 2);
    if (!ctype_digit($expires) || (int) $expires < time())
        return false;
    $input = trim(preg_replace('/\D/', '', $input) ?? '');
    return $input !== '' && hash_equals(captcha_sign($input, (int) $expires), $sig);
}
