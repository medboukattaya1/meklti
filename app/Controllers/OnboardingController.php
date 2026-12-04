<?php
/** Multi-step restaurant onboarding wizard. */
class OnboardingController
{
    private RestaurantService $restaurants;

    public function __construct()
    {
        $this->restaurants = new RestaurantService();
    }

    public function start(): void
    {
        $user = current_user();
        $r = $this->restaurants->forOwner($user['id']);
        if ($r && !empty($r['onboardingComplete'])) {
            redirect('dashboard');
        }
        if (!$r) {
            // restaurant is created up-front so each step can persist independently
            $r = $this->restaurants->create($user['id'], ['name' => $this->placeholderName($user), 'onboardingStep' => 1]);
            if (!$r) {
                flash('error', t('dash.error'));
                redirect('');
            }
            // New restaurants start with the free 1-month trial plan.
            $this->restaurants->grantPlan($r['id'], 'trial');
        }
        $step = max(1, min(6, (int) ($r['onboardingStep'] ?? 1)));
        redirect('onboarding/step/' . $step);
    }

    private function placeholderName(array $user): string
    {
        return ($user['name'] ?? 'Restaurant') . ' Restaurant';
    }

    public function step(int $step): void
    {
        $user = current_user();
        $r = $this->restaurants->forOwner($user['id']);
        if (!$r)
            redirect('onboarding');
        $step = max(1, min(6, $step));
        if (!empty($r['onboardingComplete']) && $step < 6) {
            redirect('dashboard');
        }
        $method = 'step' . $step;
        $this->$method($r);
    }

    private function step1(array $r): void
    {
        View::render('onboarding/step1', [
            'title' => t('onb.step1'),
            'r' => $r,
            'step' => 1,
            'errors' => [],
        ], 'layouts/onboarding.php');
    }

    public function saveStep1(): void
    {
        $this->guard();
        $r = $this->mine();
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $type = (string) ($_POST['type'] ?? 'restaurant');
        $errors = [];
        if ($name === '')
            $errors['name'] = t('validation.required', ['field' => 'name']);
        $upload = new UploadService();
        $logoPath = $upload->image('logo', 'logos', $logoErr);
        if ($logoErr)
            $errors['logo'] = t($logoErr);
        $coverPath = $upload->image('cover', 'covers', $coverErr);
        if ($coverErr)
            $errors['cover'] = t($coverErr);

        if ($errors) {
            $r = array_merge($r, ['name' => $name, 'description' => $description, 'type' => $type]);
            View::render('onboarding/step1', ['title' => t('onb.step1'), 'r' => $r, 'step' => 1, 'errors' => $errors], 'layouts/onboarding.php');
            return;
        }
        $changes = [
            'name' => $name,
            'description' => $description,
            'type' => in_array($type, array_keys(RESTAURANT_TYPES), true) ? $type : 'restaurant',
            'onboardingStep' => 2,
        ];
        if ($logoPath) {
            $upload->remove($r['logo']);
            $changes['logo'] = $logoPath;
        }
        if ($coverPath) {
            $upload->remove($r['cover']);
            $changes['cover'] = $coverPath;
        }
        $this->restaurants->update($r['id'], $changes);
        redirect('onboarding/step/2');
    }

    private function step2(array $r): void
    {
        View::render('onboarding/step2', ['title' => t('onb.step2'), 'r' => $r, 'step' => 2, 'errors' => []], 'layouts/onboarding.php');
    }

    public function saveStep2(): void
    {
        $this->guard();
        $r = $this->mine();
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $errors = [];
        if ($phone === '')
            $errors['phone'] = t('validation.required', ['field' => 'phone']);
        elseif ($msg = ValidationHelper::phone($phone))
            $errors['phone'] = $msg;
        $email = trim((string) ($_POST['email'] ?? ''));
        if ($email && ($msg = ValidationHelper::email($email)))
            $errors['email'] = $msg;
        elseif ($email && $this->restaurants->emailExists($email, $r['id']))
            $errors['email'] = t('validation.email_taken');
        if ($errors) {
            View::render('onboarding/step2', ['title' => t('onb.step2'), 'r' => array_merge($r, $_POST), 'step' => 2, 'errors' => $errors], 'layouts/onboarding.php');
            return;
        }
        $this->restaurants->update($r['id'], [
            'phone' => $phone,
            'whatsapp' => trim((string) ($_POST['whatsapp'] ?? '')),
            'email' => $email,
            'website' => trim((string) ($_POST['website'] ?? '')),
            'facebook' => trim((string) ($_POST['facebook'] ?? '')),
            'instagram' => trim((string) ($_POST['instagram'] ?? '')),
            'onboardingStep' => 3,
        ]);
        redirect('onboarding/step/3');
    }

    private function step3(array $r): void
    {
        View::render('onboarding/step3', ['title' => t('onb.step3'), 'r' => $r, 'step' => 3, 'errors' => []], 'layouts/onboarding.php');
    }

    public function saveStep3(): void
    {
        $this->guard();
        $r = $this->mine();
        $city = trim((string) ($_POST['city'] ?? ''));
        $errors = [];
        if ($city === '')
            $errors['city'] = t('validation.required', ['field' => 'city']);
        $mapsUrl = trim((string) ($_POST['mapsUrl'] ?? ''));
        if ($mapsUrl && !filter_var($mapsUrl, FILTER_VALIDATE_URL))
            $errors['mapsUrl'] = t('validation.url');
        if ($errors) {
            View::render('onboarding/step3', ['title' => t('onb.step3'), 'r' => array_merge($r, $_POST), 'step' => 3, 'errors' => $errors], 'layouts/onboarding.php');
            return;
        }
        $this->restaurants->update($r['id'], [
            'country' => trim((string) ($_POST['country'] ?? 'Tunisia')) ?: 'Tunisia',
            'city' => $city,
            'address' => trim((string) ($_POST['address'] ?? '')),
            'mapsUrl' => $mapsUrl,
            'onboardingStep' => 4,
        ]);
        redirect('onboarding/step/4');
    }

    private function step4(array $r): void
    {
        View::render('onboarding/step4', ['title' => t('onb.step4'), 'r' => $r, 'step' => 4, 'errors' => []], 'layouts/onboarding.php');
    }

    public function saveStep4(): void
    {
        $this->guard();
        $r = $this->mine();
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
        $this->restaurants->update($r['id'], [
            'openingHours' => $this->restaurants->sanitizeHours($input),
            'onboardingStep' => 5,
        ]);
        redirect('onboarding/step/5');
    }

    private function step5(array $r): void
    {
        $slug = slugify($r['name']);
        if ($slug !== $r['slug']) {
            // name was changed during onboarding; reserve the new slug if free
            if (!$this->restaurants->slugExists($slug)) {
                $this->restaurants->update($r['id'], ['slug' => $slug]);
                $r['slug'] = $slug;
            } else {
                $slug = $r['slug'];
            }
        }
        View::render('onboarding/step5', [
            'title' => t('onb.step5'),
            'r' => $r,
            'step' => 5,
            'slug' => $slug,
            'taken' => false,
            'suggestions' => [],
            'errors' => [],
        ], 'layouts/onboarding.php');
    }

    public function saveStep5(): void
    {
        $this->guard();
        $r = $this->mine();
        $slug = slugify(trim((string) ($_POST['slug'] ?? $r['slug'])));
        if ($msg = ValidationHelper::slug($slug)) {
            View::render('onboarding/step5', ['title' => t('onb.step5'), 'r' => $r, 'step' => 5, 'slug' => $slug, 'taken' => false, 'suggestions' => [], 'errors' => ['slug' => $msg]], 'layouts/onboarding.php');
            return;
        }
        if ($slug !== $r['slug'] && $this->restaurants->slugExists($slug)) {
            View::render('onboarding/step5', [
                'title' => t('onb.step5'),
                'r' => $r,
                'step' => 5,
                'slug' => $slug,
                'taken' => true,
                'suggestions' => $this->restaurants->suggestSlugs($slug),
                'errors' => ['slug' => t('validation.slug_taken')],
            ], 'layouts/onboarding.php');
            return;
        }
        $this->restaurants->update($r['id'], ['slug' => $slug, 'onboardingStep' => 6]);
        redirect('onboarding/step/6');
    }

    private function step6(array $r): void
    {
        $this->restaurants->qrRefresh($r);
        View::render('onboarding/step6', [
            'title' => t('onb.step6'),
            'r' => $r,
            'step' => 6,
            'publicUrl' => $this->restaurants->publicUrl($r),
        ], 'layouts/onboarding.php');
    }

    public function finish(): void
    {
        $this->guard();
        $r = $this->mine();
        $this->restaurants->update($r['id'], [
            'onboardingComplete' => true,
            'onboardingStep' => 6,
            'published' => true,
        ]);
        $this->restaurants->qrRefresh(array_merge($r, ['onboardingComplete' => true]));
        flash('success', t('onb.finished'));
        redirect('dashboard');
    }

    // ─── helpers ─────────────────────────────────────────────────────────

    private function guard(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            redirect('onboarding');
        }
        if (!csrf_check()) {
            http_response_code(419);
            flash('error', t('validation.csrf'));
            redirect('onboarding');
        }
    }

    private function mine(): array
    {
        $r = $this->restaurants->forOwner(current_user()['id']);
        if (!$r)
            redirect('onboarding');
        return $r;
    }
}
