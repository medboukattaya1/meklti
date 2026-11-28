<?php
class AuthMiddleware
{
    public static function handle(): void
    {
        if (current_user() === null) {
            if (self::wantsJson())
                ResponseHelper::error(t('auth.unauthorized'), 401);
            $_SESSION['intended'] = current_path();
            flash('warning', t('auth.login_required'));
            redirect('login');
        }
    }

    public static function wantsJson(): bool
    {
        return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json')
            || str_starts_with(current_path(), 'api/');
    }
}
