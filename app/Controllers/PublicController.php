<?php
/** Public restaurant page rendered from the slug — no auth required. */
class PublicController
{
    private RestaurantService $restaurants;
    private MenuService $menu;

    public function __construct()
    {
        $this->restaurants = new RestaurantService();
        $this->menu = new MenuService();
    }

    public function show(string $slug): void
    {
        $r = $this->restaurants->bySlug($slug);
        if (!$r) {
            // support old slugs via stored redirect history
            $old = null;
            foreach ($this->restaurants->all() as $cand) {
                if (in_array($slug, $cand['oldSlugs'] ?? [], true)) {
                    $old = $cand;
                    break;
                }
            }
            if ($old) {
                header('Location: ' . $this->restaurants->publicUrl($old), true, 301);
                exit;
            }
            http_response_code(404);
            View::render('public/404', ['title' => '404'], 'layouts/main.php');
            return;
        }
        $privileged = current_user() && (current_user()['id'] === $r['ownerId'] || is_admin());
        if ((!$this->isPubliclyVisible($r) && !$privileged)) {
            // deleted/deactivated/expired plan → hard 404 + explicit deindex signal
            http_response_code(404);
            header('X-Robots-Tag: noindex, nofollow', true);
            View::render('public/404', ['title' => '404'], 'layouts/main.php');
            return;
        }

        $lang = in_array($r['language'] ?? '', PAGE_LANGUAGES, true) ? $r['language'] : DEFAULT_LOCALE;
        // Public customer page renders in the restaurant's chosen language,
        // independent of the visitor's dashboard locale.
        $GLOBALS['__pub_locale_override'] = $lang;
        $categories = array_values(array_filter($this->menu->categories($r['id']), fn($c) => !empty($c['active'])));
        $onlyAvailable = empty($r['showUnavailable']);
        $menu = [];
        foreach ($categories as $c) {
            $items = $this->menu->itemsByCategory($r['id'], $c['id'], $onlyAvailable);
            if (!empty($items) || !$onlyAvailable) {
                $menu[] = ['category' => $c, 'items' => $items];
            }
        }
        // anonymous visit counting (restaurant page)
        VisitCounter::track('r/' . $slug, $r['id']);

        View::render('public/restaurant', [
            'title' => $r['name'],
            'r' => $r,
            'lang' => $lang,
            'menu' => $menu,
            'status' => $this->restaurants->openingStatus($r),
            'publicUrl' => $this->restaurants->publicUrl($r),
        ], 'layouts/public.php');
    }

    /** Dynamic sitemap: static pages + every published, active restaurant. */
    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=UTF-8');
        $today = gmdate('Y-m-d');
        $urls = [
            ['loc' => url(''), 'priority' => '1.0', 'freq' => 'weekly'],
            ['loc' => url('about'), 'priority' => '0.8', 'freq' => 'monthly'],
            ['loc' => url('contact'), 'priority' => '0.8', 'freq' => 'monthly'],
        ];
        foreach ($this->restaurants->all() as $r) {
            if ($this->isPubliclyVisible($r)) {
                $urls[] = [
                    'loc' => $this->restaurants->publicUrl($r),
                    'priority' => '0.7',
                    'freq' => 'weekly',
                ];
            }
        }
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo "  <url>\n";
            echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1) . "</loc>\n";
            echo "    <lastmod>$today</lastmod>\n";
            echo '    <changefreq>' . $u['freq'] . "</changefreq>\n";
            echo '    <priority>' . $u['priority'] . "</priority>\n";
            echo "  </url>\n";
        }
        echo '</urlset>' . "\n";
        exit;
    }

    /** A restaurant page is indexable only when published + plan active. */
    private function isPubliclyVisible(array $r): bool
    {
        return !empty($r['published']) && $this->restaurants->planActive($r);
    }
}
