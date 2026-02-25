<?php

namespace Core;

/**
 * AFRITRAVEL View Engine
 *
 * Simple PHP template renderer with:
 *  - Layout/section system (like @extends / @yield)
 *  - Shared global variables
 *  - Caching friendly (output buffering)
 *  - Partials / includes
 *  - Escaping helper
 */
class View
{
    /** @var array Variables shared across all views */
    private static array $shared = [];

    /** @var array Section buffer stack */
    private static array $sections = [];
    private static ?string $activeSection = null;

    // ──────────────────────────────────────────────
    // Render
    // ──────────────────────────────────────────────

    /**
     * Render a view file and return the HTML string.
     *
     * @param string $view  Dot-notation e.g. 'tours.index'
     * @param array  $data  Variables to extract into scope
     */
    public static function render(string $view, array $data = []): string
    {
        $path = self::resolvePath($view);

        if (!file_exists($path)) {
            throw new \RuntimeException("View [{$view}] not found at [{$path}].");
        }

        // Merge shared data
        $data = array_merge(self::$shared, $data);

        // Make auth & flash available everywhere
        $data['auth'] = Auth::user();
        $data['flash'] = Session::allFlash();
        $data['csrfField'] = CSRF::field();
        $data['csrfToken'] = CSRF::token();

        ob_start();
        extract($data, EXTR_SKIP);
        require $path;
        return ob_get_clean();
    }

    /**
     * Render a view wrapped in a layout.
     *
     * @param string $view    The inner view  e.g. 'tours.index'
     * @param array  $data    Data for the view
     * @param string $layout  Layout view      e.g. 'layouts.app'
     */
    public static function renderWithLayout(string $view, array $data = [], string $layout = 'layouts.app'): string
    {
        // Render inner view — sections will be captured
        $content = self::render($view, $data);

        // Provide $content to the layout
        $data['content'] = $content;

        return self::render($layout, $data);
    }

    // ──────────────────────────────────────────────
    // Sections (for layouts)
    // ──────────────────────────────────────────────

    /**
     * Start capturing a named section.
     * Call in a view: View::start('title');
     */
    public static function start(string $name): void
    {
        self::$activeSection = $name;
        ob_start();
    }

    /**
     * End the current section.
     * Call in a view: View::end();
     */
    public static function end(): void
    {
        if (!self::$activeSection)
            return;
        self::$sections[self::$activeSection] = ob_get_clean();
        self::$activeSection = null;
    }

    /**
     * Yield/output a named section in a layout.
     * Call in layout: View::yield('title', 'Default Title');
     */
    public static function yield (string $name, string $default = ''): string
    {
        return self::$sections[$name] ?? $default;
    }

    // ──────────────────────────────────────────────
    // Partials
    // ──────────────────────────────────────────────

    /**
     * Include a partial view inline.
     * Call in a view: <?= View::partial('partials.navbar', ['user' => $auth]) ?>
     */
    public static function partial(string $view, array $data = []): string
    {
        // Merge in sections so partials can see them
        return self::render($view, array_merge(self::$shared, $data));
    }

    // ──────────────────────────────────────────────
    // Shared Data
    // ──────────────────────────────────────────────

    /**
     * Share a variable with ALL views.
     */
    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function shareMany(array $data): void
    {
        self::$shared = array_merge(self::$shared, $data);
    }

    // ──────────────────────────────────────────────
    // Helpers available inside views
    // ──────────────────────────────────────────────

    /**
     * Output a URL for a named route.
     */
    public static function routeUrl(string $name, array $params = []): string
    {
        global $router;
        return $router->route($name, $params);
    }

    /**
     * Build an asset URL.
     */
    public static function asset(string $path): string
    {
        return rtrim(ASSET_URL, '/') . '/' . ltrim($path, '/');
    }

    // ──────────────────────────────────────────────
    // Internals
    // ──────────────────────────────────────────────

    private static function resolvePath(string $view): string
    {
        // Convert dot notation to directory separator
        $relative = str_replace('.', DIRECTORY_SEPARATOR, $view) . '.php';
        return rtrim(VIEW_PATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relative;
    }
}