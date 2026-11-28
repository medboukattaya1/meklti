<?php
class AdminMiddleware
{
    public static function handle(): void
    {
        if (current_user() === null) {
            redirect('login');
        }
        if (!is_admin()) {
            http_response_code(403);
            flash('error', t('auth.forbidden'));
            redirect('dashboard');
        }
    }
}
