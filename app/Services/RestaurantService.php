<?php
/** Restaurant lifecycle, ownership checks, slug management, opening hours. */

class RestaurantService
{
    private JsonStorage $restaurants;
    private QRCodeService $qr;

    public function __construct()
    {
        $this->restaurants = new JsonStorage('restaurants.json');
        $this->qr = new QRCodeService();
    }

    /**
     * The restaurant the current user may manage: their own, or — for admins —
     * the one selected via ?restaurant= (impersonation to edit any restaurant).
     */
    public function forOwner(string $ownerId): ?array
    {
        if (is_admin()) {
            $selected = trim((string) ($_GET['restaurant'] ?? ($_SESSION['admin_restaurant'] ?? '')));
            if ($selected !== '') {
                $r = $this->get($selected) ?? $this->bySlug($selected);
                if ($r) {
                    $_SESSION['admin_restaurant'] = $r['id'];
                    return $r;
                }
            }
            if (isset($_SESSION['admin_restaurant'])) {
                return $this->get($_SESSION['admin_restaurant']);
            }
            return null;
        }
        return $this->restaurants->findWhere(fn($r) => ($r['ownerId'] ?? '') === $ownerId);
    }

    public function bySlug(string $slug): ?array
    {
        return $this->restaurants->findWhere(fn($r) => mb_strtolower($r['slug'] ?? '') === mb_strtolower($slug));
    }

    // ─── Plans ───────────────────────────────────────────────────────────
    // trial      → 1 month from onboarding finish (or registration)
    // annual     → 1 year from the moment the admin upgrades
    // permanent  → never expires

    public const PLAN_DURATIONS = ['trial' => 30, 'annual' => 365];

    /** Grant/extend a plan; starts now (or extends an unexpired plan). 'permanent' never expires. */
    public function grantPlan(string $restaurantId, string $plan): bool
    {
        if ($plan === 'permanent') {
            $r = $this->get($restaurantId);
            if (!$r)
                return false;
            return $this->update($restaurantId, [
                'plan' => 'permanent',
                'planStartedAt' => gmdate('c'),
                'planExpiresAt' => null,
            ]);
        }
        $days = self::PLAN_DURATIONS[$plan] ?? null;
        if ($days === null)
            return false;
        $r = $this->get($restaurantId);
        if (!$r)
            return false;
        $base = time();
        if (!empty($r['planExpiresAt'])) {
            $current = strtotime($r['planExpiresAt']);
            if ($current > $base) // extend an unexpired plan
                $base = $current;
        }
        return $this->update($restaurantId, [
            'plan' => $plan,
            'planStartedAt' => gmdate('c'),
            'planExpiresAt' => gmdate('c', $base + $days * 86400),
        ]);
    }

    /** Plan is active when not expired (or when permanent / legacy — no expiry). */
    public function planActive(array $r): bool
    {
        if (($r['plan'] ?? '') === 'permanent')
            return true;
        if (!isset($r['planExpiresAt']) || $r['planExpiresAt'] === null)
            return true; // legacy restaurant — grandfathered
        return strtotime($r['planExpiresAt']) > time();
    }

    public function planDaysLeft(array $r): ?int
    {
        if (($r['plan'] ?? '') === 'permanent')
            return null; // permanent — no countdown
        if (!isset($r['planExpiresAt']) || $r['planExpiresAt'] === null)
            return null;
        return max(0, (int) ceil((strtotime($r['planExpiresAt']) - time()) / 86400));
    }

    public function get(string $id): ?array
    {
        return $this->restaurants->find($id);
    }

    public function slugExists(string $slug): bool
    {
        return $this->bySlug($slug) !== null;
    }

    /** Check if an email is already used by another restaurant (case-insensitive). */
    public function emailExists(string $email, ?string $excludeId = null): bool
    {
        $email = mb_strtolower(trim($email));
        if ($email === '')
            return false;
        return $this->restaurants->findWhere(fn($r) =>
            mb_strtolower(trim($r['email'] ?? '')) === $email &&
            ($excludeId === null || ($r['id'] ?? '') !== $excludeId)
        ) !== null;
    }

    public function suggestSlugs(string $base): array
    {
        $suggestions = [];
        $base = slugify($base);
        $candidates = [
            $base . '-2',
            $base . '-01',
            $base . '-tn',
        ];
        foreach ($candidates as $c) {
            if (!$this->slugExists($c))
                $suggestions[] = $c;
        }
        $n = 3;
        while (count($suggestions) < 3) {
            $c = $base . '-' . (++$n);
            if (!$this->slugExists($c))
                $suggestions[] = $c;
        }
        return array_slice($suggestions, 0, 3);
    }

    public function create(string $ownerId, array $fields): ?array
    {
        $slug = slugify($fields['name']);
        while ($this->slugExists($slug)) {
            $slug .= '-' . random_int(2, 99);
        }
        $r = [
            'id' => uid('restaurant'),
            'ownerId' => $ownerId,
            'name' => trim($fields['name']),
            'slug' => $slug,
            'description' => trim($fields['description'] ?? ''),
            'type' => $fields['type'] ?? 'restaurant',
            'logo' => '',
            'cover' => '',
            'phone' => '',
            'whatsapp' => '',
            'email' => '',
            'website' => '',
            'facebook' => '',
            'instagram' => '',
            'country' => 'Tunisia',
            'city' => '',
            'address' => '',
            'mapsUrl' => '',
            'currency' => DEFAULT_CURRENCY,
            'timezone' => APP_TIMEZONE,
            'language' => DEFAULT_LOCALE,
            'primaryColor' => '#173F35',
            'secondaryColor' => '#286B55',
            'backgroundColor' => '#FFFDF8',
            'menuLayout' => 'cards',
            'showDescriptions' => true,
            'showUnavailable' => false,
            'openingHours' => [],
            'published' => false,
            'onboardingStep' => (int) ($fields['onboardingStep'] ?? 1),
            'onboardingComplete' => false,
            'oldSlugs' => [],
            'createdAt' => gmdate('c'),
        ];
        if (!$this->restaurants->insert($r))
            return null;
        $this->qr->generate($r);
        return $r;
    }

    public function update(string $id, array $changes): bool
    {
        if (isset($changes['slug'])) {
            $r = $this->restaurants->find($id);
            if ($r && $r['slug'] !== $changes['slug']) {
                if ($this->slugExists($changes['slug']))
                    return false;
                $changes['oldSlugs'] = array_values(array_unique(array_merge(
                    $r['oldSlugs'] ?? [],
                    [$r['slug']]
                )));
                // regenerate QR for the new URL
                $this->qr->generate(array_merge($r, $changes));
            }
        }
        return $this->restaurants->update($id, $changes);
    }

    public function qrEnsure(array $r): void
    {
        if (!$this->qr->exists($r['id'])) {
            $this->qr->generate($r);
        }
    }

    /** Regenerate the QR so it always contains the current public URL. */
    public function qrRefresh(array $r): void
    {
        $this->qr->generate($r);
    }

    public function delete(string $id): bool
    {
        // cascade
        $menu = new MenuService();
        $menu->deleteForRestaurant($id);
        return $this->restaurants->delete($id);
    }

    public function all(): array
    {
        return $this->restaurants->all();
    }

    public function publicUrl(array $r): string
    {
        return url('r/' . $r['slug']);
    }

    public function isOwnedBy(array $r, string $userId): bool
    {
        return ($r['ownerId'] ?? '') === $userId;
    }

    // ─── Opening hours ─────────────────────────────────────────────────

    /**
     * Expected input shape per day:
     * ['enabled' => true, 'slots' => [['open' => '08:00', 'close' => '22:00'], ...]]
     */
    public function sanitizeHours(array $input): array
    {
        $out = [];
        foreach (WEEKDAYS as $day) {
            $dayData = $input[$day] ?? null;
            if (!is_array($dayData) || empty($dayData['enabled'])) {
                $out[$day] = ['enabled' => false, 'slots' => []];
                continue;
            }
            $slots = [];
            foreach (($dayData['slots'] ?? []) as $slot) {
                $open = trim((string) ($slot['open'] ?? ''));
                $close = trim((string) ($slot['close'] ?? ''));
                if (ValidationHelper::time($open) === null && ValidationHelper::time($close) === null) {
                    $slots[] = ['open' => $open, 'close' => $close];
                }
            }
            $out[$day] = ['enabled' => true, 'slots' => $slots];
        }
        return $out;
    }

    /**
     * Compute open/closed status in the restaurant's timezone.
     * Handles overnight schedules (e.g. 18:00–02:00).
     */
    public function openingStatus(array $r): array
    {
        $tz = new DateTimeZone($r['timezone'] ?? APP_TIMEZONE);
        $now = new DateTime('now', $tz);
        $dayMap = [
            'sunday' => 0,
            'monday' => 1,
            'tuesday' => 2,
            'wednesday' => 3,
            'thursday' => 4,
            'friday' => 5,
            'saturday' => 6
        ];
        $todayIdx = (int) $now->format('w');
        $todayName = array_search($todayIdx, $dayMap, true);
        $yesterdayIdx = ($todayIdx + 6) % 7;
        $yesterdayName = array_search($yesterdayIdx, $dayMap, true);
        $minutesNow = ((int) $now->format('H')) * 60 + (int) $now->format('i');
        $hours = $r['openingHours'] ?? [];

        // check yesterday's overnight slots (close < open => spans midnight)
        $y = $hours[$yesterdayName] ?? null;
        if (is_array($y) && !empty($y['enabled'])) {
            foreach ($y['slots'] as $slot) {
                $open = $this->toMinutes($slot['open'] ?? '');
                $close = $this->toMinutes($slot['close'] ?? '');
                if ($close <= $open && $minutesNow < $close) {
                    return ['status' => 'open', 'text' => null];
                }
            }
        }
        $t = $hours[$todayName] ?? null;
        if (is_array($t) && !empty($t['enabled'])) {
            foreach ($t['slots'] as $slot) {
                $open = $this->toMinutes($slot['open'] ?? '');
                $close = $this->toMinutes($slot['close'] ?? '');
                if ($close > $open) {
                    if ($minutesNow >= $open && $minutesNow < $close) {
                        return ['status' => 'open', 'text' => t('hours.closes_at', ['time' => $slot['close']])];
                    }
                    if ($minutesNow < $open) {
                        $opensLater = $opensLater ?? $slot['open'];
                    }
                } elseif ($close <= $open && $minutesNow >= $open) {
                    return ['status' => 'open', 'text' => t('hours.closes_at', ['time' => $slot['close']])];
                }
            }
            if (isset($opensLater)) {
                return ['status' => 'closed', 'text' => t('hours.opens_at', ['time' => $opensLater])];
            }
            return ['status' => 'closed', 'text' => $this->nextOpeningText($hours, $todayName)];
        }
        return ['status' => 'closed', 'text' => $this->nextOpeningText($hours, $todayName)];
    }

    private function toMinutes(string $hhmm): int
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})$/', $hhmm, $m))
            return 0;
        return ((int) $m[1]) * 60 + (int) $m[2];
    }

    /** Find next opening time scanning forward through the week. */
    private function nextOpeningText(array $hours, string $todayName): string
    {
        $order = array_values(WEEKDAYS);
        $start = array_search($todayName, $order, true);
        for ($i = 0; $i < 7; $i++) {
            $day = $order[($start + $i) % 7];
            $d = $hours[$day] ?? null;
            if (is_array($d) && !empty($d['enabled']) && !empty($d['slots'])) {
                $first = $d['slots'][0]['open'] ?? '';
                if ($first !== '') {
                    if ($i === 0)
                        return t('hours.opens_at', ['time' => $first]);
                    $key = 'hours.opens_' . $day;
                    return t($key, ['time' => $first]);
                }
            }
        }
        return t('hours.closed_today');
    }

    /** Completion percentage for dashboard. */
    public function completion(array $r): int
    {
        $checks = [
            'name' => !empty($r['name']),
            'description' => !empty($r['description']),
            'logo' => !empty($r['logo']),
            'cover' => !empty($r['cover']),
            'phone' => !empty($r['phone']),
            'address' => !empty($r['address']),
            'city' => !empty($r['city']),
            'hours' => !empty(array_filter($r['openingHours'] ?? [], fn($d) => !empty($d['enabled']))),
            'menu' => false, // filled by caller
            'published' => !empty($r['published']),
        ];
        $done = count(array_filter($checks, fn($v) => $v));
        return (int) round($done / count($checks) * 100);
    }
}
