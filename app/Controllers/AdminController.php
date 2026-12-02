<?php
/** Administration panel (admin role only). */
class AdminController
{
    private InvitationService $invitations;
    private RestaurantService $restaurants;
    private AuthService $auth;

    public function __construct()
    {
        $this->invitations = new InvitationService();
        $this->restaurants = new RestaurantService();
        $this->auth = new AuthService();
    }

    public function overview(): void
    {
        $users = $this->auth->all();
        $owners = array_values(array_filter($users, fn($u) => ($u['role'] ?? '') === 'owner'));
        $restaurants = $this->restaurants->all();
        // map restaurant id → name for the visit stats table
        $restaurantNames = [];
        foreach ($restaurants as $r)
            $restaurantNames[$r['id']] = $r['name'];
        View::render('admin/overview', [
            'title' => t('admin.panel'),
            'owners' => $owners,
            'restaurants' => $restaurants,
            'invitations' => $this->invitations->all(),
            'visitTotal' => VisitCounter::total(),
            'visitToday' => VisitCounter::today(),
            'visitChart' => VisitCounter::last7days(),
            'visitTop' => VisitCounter::topRestaurants(),
            'restaurantNames' => $restaurantNames,
        ], 'layouts/admin.php');
    }

    public function users(): void
    {
        View::render('admin/users', [
            'title' => t('admin.users'),
            'users' => $this->auth->all(),
            'restaurants' => $this->restaurants->all(),
        ], 'layouts/admin.php');
    }

    public function restaurants(): void
    {
        View::render('admin/restaurants', [
            'title' => t('admin.restaurants'),
            'restaurants' => $this->restaurants->all(),
            'users' => $this->auth->all(),
        ], 'layouts/admin.php');
    }

    public function invitations(): void
    {
        View::render('admin/invitations', [
            'title' => t('admin.invitations'),
            'invitations' => $this->invitations->all(),
        ], 'layouts/admin.php');
    }

    public function messages(): void
    {
        $store = new JsonStorage('contact_messages.json');
        $rows = $store->all();
        usort($rows, fn($a, $b) => strcmp($b['createdAt'] ?? '', $a['createdAt'] ?? ''));
        View::render('admin/messages', [
            'title' => t('admin.messages'),
            'messages' => $rows,
        ], 'layouts/admin.php');
    }

    public function deleteMessage(): void
    {
        (new JsonStorage('contact_messages.json'))->delete((string) ($_POST['id'] ?? ''));
        flash('success', t('dash.deleted'));
        redirect('admin/messages');
    }

    // ─── actions ─────────────────────────────────────────────────────────

    public function createInvitation(): void
    {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));

        // Only new emails can be invited — existing accounts are rejected.
        if ($email !== '' && $this->auth->findByEmail($email)) {
            flash('error', t('validation.email_taken'));
            redirect('admin/invitations');
        }

        $inv = $this->invitations->create($email, trim((string) ($_POST['restaurantName'] ?? '')));
        $link = $this->invitations->linkFor($inv);

        // Send the register link by email when we have a recipient.
        $mailError = null;
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $sent = InvitationMailer::sendInvitation($email, $link, $inv['restaurantName'] ?? '');
            if (!$sent['ok'])
                $mailError = $sent['error'];
        }

        flash('success', t('admin.invitation_created'));
        if ($mailError)
            flash('error', t('admin.invitation_mail_failed'));
        $_SESSION['last_invitation_link'] = $link;
        redirect('admin/invitations');
    }

    public function revokeInvitation(): void
    {
        $id = (string) ($_POST['id'] ?? '');
        if (!$this->invitations->revoke($id)) {
            flash('error', t('admin.invitation_cannot_revoke'));
        } else {
            flash('success', t('admin.invitation_revoked'));
        }
        redirect('admin/invitations');
    }

    public function deleteInvitation(): void
    {
        $id = (string) ($_POST['id'] ?? '');
        if ($id && $this->invitations->delete($id)) {
            flash('success', t('dash.deleted'));
        } else {
            flash('error', t('admin.invitation_cannot_delete'));
        }
        redirect('admin/invitations');
    }

    public function toggleRestaurant(): void
    {
        $id = (string) ($_POST['id'] ?? '');
        $r = $this->restaurants->get($id);
        if ($r) {
            $this->restaurants->update($id, ['published' => !$r['published']]);
            flash('success', t('dash.saved'));
        }
        redirect('admin/restaurants');
    }

    public function deleteRestaurant(): void
    {
        $id = (string) ($_POST['id'] ?? '');
        $r = $this->restaurants->get($id);
        if ($r) {
            (new UploadService())->remove($r['logo']);
            (new UploadService())->remove($r['cover']);
            $this->restaurants->delete($id);
            flash('success', t('dash.deleted'));
        }
        redirect('admin/restaurants');
    }

    public function editRestaurant(): void
    {
        $id = (string) ($_POST['id'] ?? '');
        $r = $this->restaurants->get($id);
        if ($r) {
            $name = trim((string) ($_POST['name'] ?? ''));
            $city = trim((string) ($_POST['city'] ?? ''));
            $published = !empty($_POST['published']);
            if ($name !== '') {
                $this->restaurants->update($id, ['name' => $name, 'city' => $city, 'published' => $published]);
            }
            flash('success', t('dash.saved'));
        }
        redirect('admin/restaurants');
    }

    /** Admin's own account (email + password). */
    public function accountForm(): void
    {
        View::render('admin/account', [
            'title' => t('account.title'),
            'user' => current_user(),
            'errors' => [],
        ], 'layouts/admin.php');
    }

    /** Change own email — requires the current password. */
    public function emailSave(): void
    {
        $user = current_user();
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];

        if ($msg = ValidationHelper::email($email))
            $errors['email'] = $msg;
        elseif ($email !== $user['email'] && $this->auth->findByEmail($email))
            $errors['email'] = t('validation.email_taken');
        if (!$this->auth->verifyPassword($user, $password))
            $errors['password'] = t('account.wrong_password');

        if ($errors) {
            View::render('admin/account', [
                'title' => t('account.title'),
                'user' => $user,
                'errors' => $errors,
            ], 'layouts/admin.php');
            return;
        }

        $this->auth->update($user['id'], ['email' => $email]);
        flash('success', t('account.email_changed'));
        redirect('admin/account');
    }

    /** Change own password — requires the current password. */
    public function passwordSave(): void
    {
        $user = current_user();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirm'] ?? '');
        $errors = [];

        if (!$this->auth->verifyPassword($user, $current))
            $errors['current_password'] = t('account.wrong_password');
        if ($msg = ValidationHelper::password($new))
            $errors['new_password'] = $msg;
        if ($new !== $confirm)
            $errors['new_password_confirm'] = t('validation.password_match');
        if (!$errors && $this->auth->verifyPassword($user, $new))
            $errors['new_password'] = t('account.same_password');

        if ($errors) {
            View::render('admin/account', [
                'title' => t('account.title'),
                'user' => $user,
                'errors' => $errors,
            ], 'layouts/admin.php');
            return;
        }

        $this->auth->update($user['id'], ['password' => $new]);
        flash('success', t('account.password_changed'));
        redirect('admin/account');
    }

    /** Admin resets any user's password without knowing the old one. */
    public function resetUserPassword(): void
    {
        $id = (string) ($_POST['id'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $user = $this->auth->find($id);

        if (!$user || ($user['role'] ?? '') === 'admin') {
            flash('error', t('auth.forbidden'));
        } elseif ($msg = ValidationHelper::password($new)) {
            flash('error', $msg);
        } else {
            $this->auth->update($id, ['password' => $new]);
            flash('success', t('admin.password_reset_ok', ['name' => $user['name']]));
        }
        redirect('admin/users');
    }

    public function deleteUser(): void
    {
        $id = (string) ($_POST['id'] ?? '');
        $user = (new JsonStorage('users.json'))->find($id);
        if ($user && ($user['role'] ?? '') !== 'admin') {
            // delete owned restaurant too
            $r = $this->restaurants->forOwner($id);
            if ($r) {
                $this->restaurants->delete($r['id']);
            }
            (new JsonStorage('users.json'))->delete($id);
            flash('success', t('dash.deleted'));
        }
        redirect('admin/users');
    }

    /** Admin updates a restaurant's plan (trial or annual). */
    public function updatePlan(): void
    {
        $id = (string) ($_POST['id'] ?? '');
        $plan = (string) ($_POST['plan'] ?? '');
        if ($this->restaurants->get($id) && $this->restaurants->grantPlan($id, $plan)) {
            flash('success', t('admin.plan_updated'));
        } else {
            flash('error', t('admin.plan_invalid'));
        }
        redirect('admin/restaurants');
    }

    /** Leave "editing another restaurant" mode and go back to the admin panel. */
    public function exitRestaurant(): void
    {
        unset($_SESSION['admin_restaurant']);
        redirect('admin');
    }

    public function settings(): void
    {
        $store = new JsonStorage('settings.json');
        View::render('admin/settings', [
            'title' => t('admin.settings'),
            'settings' => $store->findWhere(fn($s) => true) ?? ['platformName' => APP_NAME, 'tagline' => APP_TAGLINE],
        ], 'layouts/admin.php');
    }

    public function saveSettings(): void
    {
        $store = new JsonStorage('settings.json');
        $existing = $store->findWhere(fn($s) => true);
        $data = [
            'id' => $existing['id'] ?? 'settings_main',
            'platformName' => trim((string) ($_POST['platformName'] ?? APP_NAME)) ?: APP_NAME,
            'tagline' => trim((string) ($_POST['tagline'] ?? '')),
            'freePlanNote' => trim((string) ($_POST['freePlanNote'] ?? '')),
        ];
        if ($existing) {
            $store->update($data['id'], $data);
        } else {
            $store->insert($data);
        }
        flash('success', t('dash.saved'));
        redirect('admin/settings');
    }
}
