<?php
/** Layout helpers: render views inside layouts, share common context. */

class View
{
    /** Data passed to every view. */
    public static array $shared = [];

    public static function render(string $template, array $data = [], string $layout = 'layouts/main.php'): void
    {
        extract($data, EXTR_SKIP);
        $content = self::partial($template, $data);
        require VIEWS_PATH . '/' . $layout;
    }

    public static function renderAjax(string $template, array $data = []): void
    {
        echo self::partial($template, $data);
    }

    public static function partial(string $template, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require VIEWS_PATH . '/' . $template . '.php';
        return (string) ob_get_clean();
    }
}

/** Shared navigation for dashboard layout. */
function dashboard_nav(string $active): array
{
    return [
        ['path' => 'dashboard', 'key' => 'nav.overview', 'icon' => '📊'],
        ['path' => 'dashboard/restaurant', 'key' => 'nav.my_restaurant', 'icon' => '🏪'],
        ['path' => 'dashboard/menu', 'key' => 'nav.menu', 'icon' => '🍽️'],
        ['path' => 'dashboard/hours', 'key' => 'nav.hours', 'icon' => '🕐'],
        ['path' => 'dashboard/qr', 'key' => 'nav.qr', 'icon' => '📱'],
        ['path' => 'dashboard/appearance', 'key' => 'nav.appearance', 'icon' => '🎨'],
        ['path' => 'dashboard/settings', 'key' => 'nav.settings', 'icon' => '⚙️'],
        ['path' => 'dashboard/account', 'key' => 'account.title', 'icon' => '👤'],
    ];
}
