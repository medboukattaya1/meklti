<?php
/** Landing, about, contact, login/logout, language switch. */
class HomeController
{
    public function landing(): void
    {
        View::render('public/landing', ['title' => APP_NAME . ' — ' . APP_TAGLINE], 'layouts/landing.php');
    }

    public function about(): void
    {
        View::render('public/about', ['title' => t('about.title')], 'layouts/main.php');
    }

    public function contact(): void
    {
        View::render('public/contact', ['title' => t('contact.title')], 'layouts/main.php');
    }

    public function loginForm(): void
    {
        if (current_user()) {
            redirect(is_admin() ? 'admin' : 'dashboard');
        }
        View::render('auth/login', ['title' => t('auth.login')], 'layouts/auth.php');
    }

    public function loginSubmit(): void
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $auth = new AuthService();

        if ($auth->tooManyAttempts(mb_strtolower($email))) {
            flash('error', t('auth.rate_limited'));
            redirect('login');
        }
        $user = $auth->verifyLogin($email, $password);
        if (!$user) {
            $auth->recordAttempt(mb_strtolower($email));
            flash('error', t('auth.bad_credentials'));
            redirect('login');
        }
        $auth->clearAttempts(mb_strtolower($email));
        login_user($user);
        $intended = $_SESSION['intended'] ?? null;
        unset($_SESSION['intended']);
        if ($intended && !str_starts_with($intended, 'admin')) {
            redirect($intended);
        }
        redirect($user['role'] === 'admin' ? 'admin' : 'dashboard');
    }

    public function logout(): void
    {
        logout_user();
        session_boot();
        flash('success', t('auth.logged_out'));
        redirect('');
    }

    public function setLocale(): void
    {
        $locale = (string) ($_GET['lang'] ?? '');
        i18n_set_locale($locale);
        $back = $_SERVER['HTTP_REFERER'] ?? url('');
        header('Location: ' . $back);
        exit;
    }
}
