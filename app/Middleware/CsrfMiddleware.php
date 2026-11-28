<?php
/** CSRF middleware for state-changing requests (POST). */
class CsrfMiddleware
{
    public static function handle(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!csrf_check()) {
                if (AuthMiddleware::wantsJson()) {
                    ResponseHelper::error(t('validation.csrf'), 419);
                }
                http_response_code(419);
                flash('error', t('validation.csrf'));
                redirect(current_path() ?: '');
            }
        }
    }
}
