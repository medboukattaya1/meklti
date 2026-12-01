<?php
/** Landing, about, contact, login/logout, language switch. */
class HomeController
{
    public function landing(): void
    {
        VisitCounter::track('');
        View::render('public/landing', ['title' => APP_NAME . ' — ' . APP_TAGLINE], 'layouts/landing.php');
    }

    public function about(): void
    {
        View::render('public/about', ['title' => t('about.title')], 'layouts/landing.php');
    }

    /** Forward the contact form by email to the platform inbox. */
    private function sendContactEmail(array $form): array
    {
        $subject = '[Meklti Contact] ' . ($form['subject'] !== '' ? $form['subject'] : '(sans objet)');
        $esc = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $html = '<p><strong>Nom :</strong> ' . $esc($form['name']) . '<br>'
            . '<strong>Email :</strong> ' . $esc($form['email']) . '<br>'
            . '<strong>Objet :</strong> ' . $esc($form['subject']) . '</p>'
            . '<hr><p>' . nl2br($esc($form['message'])) . '</p>'
            . '<p style="color:#888;font-size:12px">Envoyé depuis le formulaire de contact meklti.tn — '
            . $esc(gmdate('Y-m-d H:i')) . ' UTC</p>';
        $text = "Nom : {$form['name']}\nEmail : {$form['email']}\nObjet : {$form['subject']}\n\n{$form['message']}";

        return (new Mailer())->send(CONTACT_TO, $subject, $html, $text, $form['email']);
    }

    public function contact(): void
    {
        $form = $_SESSION['contact_form'] ?? [];
        $errors = $_SESSION['contact_errors'] ?? [];
        unset($_SESSION['contact_form'], $_SESSION['contact_errors']);
        View::render('public/contact', [
            'title' => t('contact.title'),
            'form' => $form,
            'errors' => $errors,
        ], 'layouts/landing.php');
    }

    public function contactSubmit(): void
    {
        $form = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'subject' => trim((string) ($_POST['subject'] ?? '')),
            'message' => trim((string) ($_POST['message'] ?? '')),
        ];
        $errors = [];

        foreach (['name' => 120, 'subject' => 160] as $field => $maxLength) {
            $length = mb_strlen($form[$field]);
            if ($length === 0) {
                $errors[$field] = t('contact.validation.required');
            } elseif ($length > $maxLength) {
                $errors[$field] = t('contact.validation.too_long');
            }
        }
        if ($form['email'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = t('validation.email');
        } elseif (mb_strlen($form['email']) > 254) {
            $errors['email'] = t('contact.validation.too_long');
        }
        $messageLength = mb_strlen($form['message']);
        if ($messageLength < 10) {
            $errors['message'] = t('contact.validation.message_short');
        } elseif ($messageLength > 5000) {
            $errors['message'] = t('contact.validation.message_long');
        }

        // Spam protection: hidden honeypot + arithmetic captcha.
        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            $errors['captcha'] = t('contact.validation.captcha'); // bot — fail silently
        } elseif (!captcha_verify((string) ($_POST['captcha'] ?? ''), (string) ($_POST['captcha_hash'] ?? ''))) {
            $errors['captcha'] = t('contact.validation.captcha');
        }

        if ($errors) {
            $_SESSION['contact_form'] = $form;
            $_SESSION['contact_errors'] = $errors;
            flash('error', t('contact.validation.fix_errors'));
            redirect('contact');
        }

        $submitted = (new JsonStorage('contact_messages.json'))->insert([
            'id' => uid('message'),
            'name' => $form['name'],
            'email' => mb_strtolower($form['email']),
            'subject' => $form['subject'],
            'message' => $form['message'],
            'locale' => i18n_locale(),
            'emailed' => $this->sendContactEmail($form)['ok'],
            'createdAt' => gmdate('c'),
        ]);
        if (!$submitted) {
            $_SESSION['contact_form'] = $form;
            flash('error', t('contact.error'));
            redirect('contact');
        }

        flash('success', t('contact.success'));
        redirect('contact');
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
