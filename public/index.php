<?php

/**
 * AFRITRAVEL - Application Bootstrap
 * Entry point: public/index.php
 *
 * Load order:
 *  1. Config files
 *  2. Core classes (PSR-4 style manual autoloader)
 *  3. Start session
 *  4. Security headers
 *  5. Load routes
 *  6. Dispatch request
 */

// ─────────────────────────────────────────────
// 1. Config
// ─────────────────────────────────────────────
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../config/payments.php';

// ─────────────────────────────────────────────
// 2. Autoloader (Core + Controllers + Models + Services)
// ─────────────────────────────────────────────
spl_autoload_register(function (string $class): void {
    // Namespace map: Namespace prefix => directory
    $namespaces = [
        'Core\\' => ROOT_PATH . '/core/',
        'Controllers\\' => ROOT_PATH . '/controllers/',
        'Models\\' => ROOT_PATH . '/models/',
        'Services\\' => ROOT_PATH . '/services/',
        'Middlewares\\' => ROOT_PATH . '/middlewares/',
        'Repositories\\' => ROOT_PATH . '/repositories/',
        'Helpers\\' => ROOT_PATH . '/helpers/',
    ];

    foreach ($namespaces as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
            $file = $dir . $relative . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    }
});

// ─────────────────────────────────────────────
// 3. Start Session
// ─────────────────────────────────────────────
Core\Session::start();

// ─────────────────────────────────────────────
// 4. Security Headers (emitted early)
// ─────────────────────────────────────────────
if (defined('SECURITY_HEADERS')) {
    foreach (SECURITY_HEADERS as $name => $value) {
        header("{$name}: {$value}");
    }
}

// ─────────────────────────────────────────────
// 5. Share global view data
// ─────────────────────────────────────────────
Core\View::shareMany([
    'appName' => APP_NAME,
    'appTagline' => APP_TAGLINE,
    'appUrl' => APP_URL,
    'assetUrl' => ASSET_URL,
]);

// ─────────────────────────────────────────────
// 6. Router
// ─────────────────────────────────────────────
$router = new Core\Router();

// Custom handlers
$router->fallback(function () {
    http_response_code(404);
    echo Core\View::render('errors.404', ['title' => 'Page Not Found']);
});

$router->onError(function (\Throwable $e) {
    Core\Logger::exception($e);
    http_response_code(500);
    echo Core\View::render('errors.500', [
    'title' => 'Server Error',
    'message' => APP_DEBUG ? $e->getMessage() : 'Something went wrong. Please try again.',
    ]);
});

// ─────────────────────────────────────────────
// 7. Load Routes
// ─────────────────────────────────────────────
require_once ROOT_PATH . '/routes/web.php';
require_once ROOT_PATH . '/routes/api.php';

// ─────────────────────────────────────────────
// 8. Dispatch
// ─────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';

// Strip the subfolder prefix if running under XAMPP subdirectory
// e.g. /AFRITRAVEL_WEB_APP/public/tours => /tours
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
if ($scriptDir !== '/' && str_starts_with($uri, $scriptDir)) {
    $uri = substr($uri, strlen($scriptDir)) ?: '/';
}

$router->dispatch($method, $uri);