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
        if (empty($r['published']) && !(current_user() && (current_user()['id'] === $r['ownerId'] || is_admin()))) {
            http_response_code(404);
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
        View::render('public/restaurant', [
            'title' => $r['name'],
            'r' => $r,
            'lang' => $lang,
            'menu' => $menu,
            'status' => $this->restaurants->openingStatus($r),
            'publicUrl' => $this->restaurants->publicUrl($r),
        ], 'layouts/public.php');
    }
}
