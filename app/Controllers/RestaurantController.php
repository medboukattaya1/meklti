<?php
/** Owner dashboard: overview, restaurant profile, hours, QR, appearance, settings. */
class RestaurantController
{
    private RestaurantService $restaurants;
    private MenuService $menu;
    private AuthService $auth;

    public function __construct()
    {
        $this->restaurants = new RestaurantService();
        $this->menu = new MenuService();
        $this->auth = new AuthService();
    }

    /** Resolve the current user's restaurant, or redirect to onboarding. */
    private function myRestaurant(): ?array
    {
        $user = current_user();
        $r = $this->restaurants->forOwner($user['id']);
        if (!$r) {
            redirect('onboarding');
        }
        return $r;
    }

    public function dashboard(): void
    {
        $r = $this->myRestaurant();
        $this->restaurants->qrRefresh($r);
        $cats = $this->menu->categories($r['id']);
        $items = $this->menu->items($r['id']);
        $completion = $this->restaurants->completion($r);
        // menu presence counts toward completion (~1 of 10 checks)
        if (!empty($items))
            $completion = min(100, $completion + 10);
        View::render('dashboard/overview', [
            'title' => t('nav.overview'),
            'r' => $r,
            'planDaysLeft' => $this->restaurants->planDaysLeft($r),
            'categories' => $cats,
            'items' => $items,
            'featured' => array_values(array_filter($items, fn($i) => !empty($i['featured']))),
            'completion' => $completion,
            'publicUrl' => $this->restaurants->publicUrl($r),
            'status' => $this->restaurants->openingStatus($r),
        ], 'layouts/dashboard.php');
    }

    /** Owner requests a permanent subscription (250 TND) — notifies the admin. */
    public function requestPermanent(): void
    {
        $user = current_user();
        $r = $this->myRestaurant();
        if (($r['plan'] ?? '') === 'permanent') {
            redirect('dashboard');
        }
        // store the request so the admin sees it in the admin panel
        (new JsonStorage('permanent_requests.json'))->insert([
            'id' => uid('perfreq'),
            'restaurantId' => $r['id'],
            'restaurantName' => $r['name'],
            'ownerName' => $user['name'],
            'ownerEmail' => $user['email'],
            'status' => 'pending',
            'price' => PERMANENT_PLAN_PRICE,
            'createdAt' => gmdate('c'),
        ]);
        // email the admin (best effort)
        $link = url('admin/restaurants');
        $esc = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $html = '<p><strong>' . $esc($r['name']) . '</strong> (' . $esc($user['email']) . ') '
            . $esc(t('perm.mail_body')) . ' — ' . PERMANENT_PLAN_PRICE . ' ' . DEFAULT_CURRENCY
            . '</p><p><a href="' . $esc($link) . '">' . $esc(t('perm.mail_cta')) . '</a></p>';
        (new Mailer())->send(CONTACT_TO, '[Meklti] ' . t('perm.mail_subject'), $html, strip_tags($html));
        flash('success', t('perm.request_sent'));
        redirect('dashboard');
    }

    public function restaurantForm(): void
    {
        $r = $this->myRestaurant();
        View::render('dashboard/restaurant', [
            'title' => t('nav.my_restaurant'),
            'r' => $r,
            'errors' => [],
        ], 'layouts/dashboard.php');
    }

    public function restaurantSave(): void
    {
        $r = $this->myRestaurant();
        $errors = [];
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $type = (string) ($_POST['type'] ?? 'restaurant');
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $whatsapp = trim((string) ($_POST['whatsapp'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $website = trim((string) ($_POST['website'] ?? ''));
        $facebook = trim((string) ($_POST['facebook'] ?? ''));
        $instagram = trim((string) ($_POST['instagram'] ?? ''));
        $city = trim((string) ($_POST['city'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));
        $mapsUrl = trim((string) ($_POST['mapsUrl'] ?? ''));

        if ($name === '')
            $errors['name'] = t('validation.required', ['field' => 'name']);
        if ($phone && ($msg = ValidationHelper::phone($phone)))
            $errors['phone'] = $msg;
        if ($email && ($msg = ValidationHelper::email($email)))
            $errors['email'] = $msg;
        elseif ($email && $this->restaurants->emailExists($email, $r['id']))
            $errors['email'] = t('validation.email_taken');
        if ($mapsUrl && !filter_var($mapsUrl, FILTER_VALIDATE_URL))
            $errors['mapsUrl'] = t('validation.url');
        if ($website && !filter_var($website, FILTER_VALIDATE_URL))
            $errors['website'] = t('validation.url');

        $upload = new UploadService();
        $changes = [
            'name' => $name,
            'description' => $description,
            'type' => in_array($type, array_keys(RESTAURANT_TYPES), true) ? $type : 'restaurant',
            'phone' => $phone,
            'whatsapp' => $whatsapp,
            'email' => $email,
            'website' => $website,
            'facebook' => $facebook,
            'instagram' => $instagram,
            'city' => $city,
            'address' => $address,
            'mapsUrl' => $mapsUrl,
        ];

        $logoPath = $upload->image('logo', 'logos', $logoErr);
        if ($logoErr)
            $errors['logo'] = t($logoErr);
        elseif ($logoPath) {
            $upload->remove($r['logo']);
            $changes['logo'] = $logoPath;
        }
        $coverPath = $upload->image('cover', 'covers', $coverErr);
        if ($coverErr)
            $errors['cover'] = t($coverErr);
        elseif ($coverPath) {
            $upload->remove($r['cover']);
            $changes['cover'] = $coverPath;
        }

        if ($errors) {
            $r = array_merge($r, $_POST);
            View::render('dashboard/restaurant', [
                'title' => t('nav.my_restaurant'),
                'r' => $r,
                'errors' => $errors,
            ], 'layouts/dashboard.php');
            return;
        }
        $this->restaurants->update($r['id'], $changes);
        flash('success', t('dash.saved'));
        redirect('dashboard/restaurant');
    }

    public function hoursForm(): void
    {
        $r = $this->myRestaurant();
        View::render('dashboard/hours', [
            'title' => t('nav.hours'),
            'r' => $r,
            'hours' => $r['openingHours'] ?? [],
        ], 'layouts/dashboard.php');
    }

    public function hoursSave(): void
    {
        $r = $this->myRestaurant();
        $input = [];
        foreach (WEEKDAYS as $day) {
            if (!empty($_POST['enabled'][$day])) {
                $slots = [];
                $opens = $_POST['open'][$day] ?? [];
                $closes = $_POST['close'][$day] ?? [];
                for ($i = 0; $i < max(1, count($opens)); $i++) {
                    $o = trim((string) ($opens[$i] ?? ''));
                    $c = trim((string) ($closes[$i] ?? ''));
                    if ($o !== '' && $c !== '')
                        $slots[] = ['open' => $o, 'close' => $c];
                }
                $input[$day] = ['enabled' => true, 'slots' => $slots];
            }
        }
        $hours = $this->restaurants->sanitizeHours($input);
        $this->restaurants->update($r['id'], ['openingHours' => $hours]);
        flash('success', t('dash.saved'));
        redirect('dashboard/hours');
    }

    public function qrPage(): void
    {
        $r = $this->myRestaurant();
        $this->restaurants->qrRefresh($r);
        View::render('dashboard/qr', [
            'title' => t('nav.qr'),
            'r' => $r,
            'publicUrl' => $this->restaurants->publicUrl($r),
        ], 'layouts/dashboard.php');
    }

    public function appearanceForm(): void
    {
        $r = $this->myRestaurant();
        View::render('dashboard/appearance', [
            'title' => t('nav.appearance'),
            'r' => $r,
        ], 'layouts/dashboard.php');
    }

    public function appearanceSave(): void
    {
        $r = $this->myRestaurant();
        $primary = trim((string) ($_POST['primaryColor'] ?? ''));
        $secondary = trim((string) ($_POST['secondaryColor'] ?? ''));
        $background = trim((string) ($_POST['backgroundColor'] ?? ''));
        $layout = (string) ($_POST['menuLayout'] ?? 'cards');
        $lang = (string) ($_POST['language'] ?? DEFAULT_LOCALE);
        $upload = new UploadService();

        $changes = [
            'primaryColor' => preg_match('/^#[0-9a-fA-F]{6}$/', $primary) ? $primary : '#173F35',
            'secondaryColor' => preg_match('/^#[0-9a-fA-F]{6}$/', $secondary) ? $secondary : '#286B55',
            'backgroundColor' => preg_match('/^#[0-9a-fA-F]{6}$/', $background) ? $background : '#FFFDF8',
            'menuLayout' => in_array($layout, MENUS_LAYOUTS, true) ? $layout : 'cards',
            'language' => in_array($lang, PAGE_LANGUAGES, true) ? $lang : DEFAULT_LOCALE,
            'showDescriptions' => !empty($_POST['showDescriptions']),
            'showUnavailable' => !empty($_POST['showUnavailable']),
        ];
        $logoPath = $upload->image('logo', 'logos', $logoErr);
        if ($logoPath) {
            $upload->remove($r['logo']);
            $changes['logo'] = $logoPath;
        }
        $coverPath = $upload->image('cover', 'covers', $coverErr);
        if ($coverPath) {
            $upload->remove($r['cover']);
            $changes['cover'] = $coverPath;
        }
        $this->restaurants->update($r['id'], $changes);
        flash('success', t('dash.saved'));
        redirect('dashboard/appearance');
    }

    public function settingsForm(): void
    {
        $r = $this->myRestaurant();
        View::render('dashboard/settings', [
            'title' => t('nav.settings'),
            'r' => $r,
            'publicUrl' => $this->restaurants->publicUrl($r),
            'slugSuggestions' => [],
            'errors' => [],
        ], 'layouts/dashboard.php');
    }

    public function settingsSave(): void
    {
        $r = $this->myRestaurant();
        $errors = [];
        $slug = slugify(trim((string) ($_POST['slug'] ?? '')));
        $published = !empty($_POST['published']);
        $currency = trim((string) ($_POST['currency'] ?? DEFAULT_CURRENCY));

        if ($slug !== $r['slug']) {
            if ($msg = ValidationHelper::slug($slug)) {
                $errors['slug'] = $msg;
            } elseif ($this->restaurants->slugExists($slug)) {
                $errors['slug'] = t('validation.slug_taken');
            }
        }
        $currency = preg_match('/^[A-Z]{3}$/', $currency) ? $currency : DEFAULT_CURRENCY;

        if ($errors) {
            View::render('dashboard/settings', [
                'title' => t('nav.settings'),
                'r' => $r,
                'publicUrl' => $this->restaurants->publicUrl($r),
                'slugSuggestions' => [],
                'errors' => $errors,
            ], 'layouts/dashboard.php');
            return;
        }

        $this->restaurants->update($r['id'], [
            'slug' => $slug,
            'published' => $published,
            'currency' => $currency,
        ]);
        if ($slug !== $r['slug']) {
            flash('warning', t('dash.slug_changed'));
        } else {
            flash('success', t('dash.saved'));
        }
        redirect('dashboard/settings');
    }

    public function slugSuggestions(): void
    {
        $r = $this->myRestaurant();
        $base = trim((string) ($_GET['base'] ?? ''));
        ResponseHelper::ok(['suggestions' => $this->restaurants->suggestSlugs($base !== '' ? $base : $r['name'])]);
    }

    public function checkSlug(): void
    {
        $this->myRestaurant();
        $slug = slugify(trim((string) ($_GET['slug'] ?? '')));
        ResponseHelper::ok(['taken' => $this->restaurants->slugExists($slug)]);
    }

    /** Account form: change own email + password. */
    public function accountForm(): void
    {
        View::render('dashboard/account', [
            'title' => t('account.title'),
            'user' => current_user(),
            'errors' => [],
        ], 'layouts/dashboard.php');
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
            View::render('dashboard/account', [
                'title' => t('account.title'),
                'user' => $user,
                'errors' => $errors,
            ], 'layouts/dashboard.php');
            return;
        }

        $this->auth->update($user['id'], ['email' => $email]);
        flash('success', t('account.email_changed'));
        redirect('dashboard/account');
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
            View::render('dashboard/account', [
                'title' => t('account.title'),
                'user' => $user,
                'errors' => $errors,
            ], 'layouts/dashboard.php');
            return;
        }

        $this->auth->update($user['id'], ['password' => $new]);
        flash('success', t('account.password_changed'));
        redirect('dashboard/account');
    }
}
