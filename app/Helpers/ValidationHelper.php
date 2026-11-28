<?php
/** Server-side validation helpers. */

class ValidationException extends Exception
{
    protected array $errors;
    public function __construct(array $errors)
    {
        $this->errors = $errors;
        parent::__construct('Validation failed');
    }
    public function getErrors(): array
    {
        return $this->errors;
    }
}

class ValidationHelper
{
    public static function require(array $data, array $fields, string $locale = 'fr'): array
    {
        $errors = [];
        foreach ($fields as $field) {
            $v = trim((string) ($data[$field] ?? ''));
            if ($v === '') {
                $errors[$field] = t('validation.required', ['field' => $field]);
            }
        }
        return $errors;
    }

    public static function email(string $value, string $locale = 'fr'): ?string
    {
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return t('validation.email');
        }
        return null;
    }

    public static function slug(string $value): ?string
    {
        if (!preg_match('/^[a-z0-9\x{0600}-\x{06FF}]+(?:-[a-z0-9\x{0600}-\x{06FF}]+)*$/u', $value)) {
            return t('validation.slug');
        }
        if (in_array($value, ['login', 'register', 'admin', 'dashboard', 'api', 'r', 'setup', 'logout'], true)) {
            return t('validation.slug_reserved');
        }
        return null;
    }

    public static function password(string $value): ?string
    {
        if (strlen($value) < 8) {
            return t('validation.password');
        }
        return null;
    }

    public static function phone(string $value): ?string
    {
        if ($value !== '' && !preg_match('/^[0-9+\s().-]{6,20}$/', $value)) {
            return t('validation.phone');
        }
        return null;
    }

    public static function time(string $value): ?string
    {
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $value)) {
            return t('validation.time');
        }
        return null;
    }

    public static function price($value): ?string
    {
        if ($value === '' || !is_numeric($value) || (float) $value < 0) {
            return t('validation.price');
        }
        return null;
    }
}
