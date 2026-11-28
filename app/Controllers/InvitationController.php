<?php
/** Invitation validation + owner registration. */
class InvitationController
{
    public function registerForm(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $service = new InvitationService();
        $result = $service->validate($token);
        if (!$result['ok']) {
            View::render('auth/register_error', [
                'title' => t('invitation.invalid'),
                'reason' => $result['reason'],
            ], 'layouts/auth.php');
            return;
        }
        $inv = $result['invitation'];
        View::render('auth/register', [
            'title' => t('auth.register'),
            'invitation' => $inv,
            'email' => $inv['email'] ?? '',
            'restaurantName' => $inv['restaurantName'] ?? '',
            'errors' => [],
            'values' => [],
        ], 'layouts/auth.php');
    }

    public function registerSubmit(): void
    {
        $token = trim((string) ($_POST['token'] ?? ''));
        $service = new InvitationService();
        $result = $service->validate($token);
        if (!$result['ok']) {
            View::render('auth/register_error', [
                'title' => t('invitation.invalid'),
                'reason' => $result['reason'],
            ], 'layouts/auth.php');
            return;
        }
        $inv = $result['invitation'];

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $terms = !empty($_POST['terms']);

        $errors = [];
        if ($name === '')
            $errors['name'] = t('validation.required', ['field' => 'name']);
        if ($email === '')
            $errors['email'] = t('validation.required', ['field' => 'email']);
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))
            $errors['email'] = t('validation.email');
        if ($msg = ValidationHelper::password($password))
            $errors['password'] = $msg;
        if ($password !== $confirm)
            $errors['password_confirm'] = t('validation.password_match');
        if ($phone === '')
            $errors['phone'] = t('validation.required', ['field' => 'phone']);
        elseif ($msg = ValidationHelper::phone($phone))
            $errors['phone'] = $msg;
        if (!$terms)
            $errors['terms'] = t('validation.terms');

        $auth = new AuthService();
        if (!$errors && $auth->findByEmail($email)) {
            $errors['email'] = t('validation.email_taken');
        }

        if ($errors) {
            View::render('auth/register', [
                'title' => t('auth.register'),
                'invitation' => $inv,
                'email' => $inv['email'] ?? $email,
                'restaurantName' => $inv['restaurantName'] ?? '',
                'errors' => $errors,
                'values' => ['name' => $name, 'email' => $email, 'phone' => $phone],
            ], 'layouts/auth.php');
            return;
        }

        $user = $auth->createUser([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => $password,
            'invitationId' => $inv['id'],
        ], 'owner');
        if (!$user) {
            $errors['email'] = t('validation.email_taken');
            View::render('auth/register', [
                'title' => t('auth.register'),
                'invitation' => $inv,
                'email' => $inv['email'] ?? $email,
                'restaurantName' => $inv['restaurantName'] ?? '',
                'errors' => $errors,
                'values' => ['name' => $name, 'email' => $email, 'phone' => $phone],
            ], 'layouts/auth.php');
            return;
        }

        $service->consume($inv, $user['id']);
        login_user($user);
        session_regenerate_id(true);
        flash('success', t('auth.welcome'));
        redirect('onboarding');
    }
}
