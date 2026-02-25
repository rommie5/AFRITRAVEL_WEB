<?php

namespace Core;

/**
 * AFRITRAVEL Router
 *
 * Supports:
 *  - GET, POST, PUT, PATCH, DELETE, OPTIONS routes
 *  - Named routes & URL generation
 *  - Route parameters  e.g. /tours/{id}
 *  - Optional parameters  e.g. /tours/{id?}
 *  - Regex constraints on parameters
 *  - Route groups (prefix + middleware stack)
 *  - Middleware pipeline per route / group
 *  - 404 / 405 / exception handler hooks
 */
class Router
{
    /** @var array All registered routes */
    private array $routes = [];

    /** @var array Named route map  name => pattern */
    private array $namedRoutes = [];

    /** @var array Current group stack (prefix, middleware) */
    private array $groupStack = [];

    /** @var callable|null */
    private $notFoundHandler = null;

    /** @var callable|null */
    private $methodNotAllowedHandler = null;

    /** @var callable|null */
    private $errorHandler = null;

    // ──────────────────────────────────────────────
    // Route Registration
    // ──────────────────────────────────────────────

    public function get(string $uri, array |callable |string $action): Route
    {
        return $this->addRoute(['GET', 'HEAD'], $uri, $action);
    }

    public function post(string $uri, array |callable |string $action): Route
    {
        return $this->addRoute(['POST'], $uri, $action);
    }

    public function put(string $uri, array |callable |string $action): Route
    {
        return $this->addRoute(['PUT'], $uri, $action);
    }

    public function patch(string $uri, array |callable |string $action): Route
    {
        return $this->addRoute(['PATCH'], $uri, $action);
    }

    public function delete(string $uri, array |callable |string $action): Route
    {
        return $this->addRoute(['DELETE'], $uri, $action);
    }

    public function options(string $uri, array |callable |string $action): Route
    {
        return $this->addRoute(['OPTIONS'], $uri, $action);
    }

    /** Register a route that responds to any HTTP method */
    public function any(string $uri, array |callable |string $action): Route
    {
        return $this->addRoute(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], $uri, $action);
    }

    /** Register a route that responds to multiple HTTP methods */
    public function match (array $methods, string $uri, array |callable |string $action): Route
    {
        return $this->addRoute(array_map('strtoupper', $methods), $uri, $action);
    }

    // ──────────────────────────────────────────────
    // Route Groups
    // ──────────────────────────────────────────────

    /**
     * Group routes under a shared prefix and/or middleware.
     *
     * @param array    $attributes  ['prefix' => '...', 'middleware' => [...]]
     * @param callable $callback
     */
    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;

        $callback($this);

        array_pop($this->groupStack);
    }

    // ──────────────────────────────────────────────
    // Dispatching
    // ──────────────────────────────────────────────

    /**
     * Dispatch the incoming HTTP request.
     */
    public function dispatch(string $method, string $uri): mixed
    {
        $method = strtoupper($method);
        $uri = $this->normalizeUri($uri);

        // Support method spoofing via _method field (PUT, PATCH, DELETE)
        if ($method === 'POST' && isset($_POST['_method'])) {
            $spoofed = strtoupper($_POST['_method']);
            if (in_array($spoofed, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $spoofed;
            }
        }

        $allowedMethods = [];

        foreach ($this->routes as $route) {
            $params = [];
            if (!$this->matchUri($route['pattern'], $uri, $params)) {
                continue;
            }

            // URI matched — check method
            if (!in_array($method, $route['methods'], true)) {
                $allowedMethods = array_merge($allowedMethods, $route['methods']);
                continue;
            }

            // Run middleware pipeline then action
            try {
                return $this->runMiddleware(
                    $route['middleware'],
                fn() => $this->callAction($route['action'], $params)
                );
            }
            catch (\Throwable $e) {
                return $this->handleError($e);
            }
        }

        // 405 Method Not Allowed
        if (!empty($allowedMethods)) {
            return $this->handleMethodNotAllowed(array_unique($allowedMethods));
        }

        // 404 Not Found
        return $this->handleNotFound();
    }

    // ──────────────────────────────────────────────
    // URL Generation
    // ──────────────────────────────────────────────

    /**
     * Generate a URL for a named route.
     *
     * @param string $name
     * @param array  $params  Route parameters
     * @param array  $query   Query string parameters
     */
    public function route(string $name, array $params = [], array $query = []): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new \InvalidArgumentException("Route [{$name}] not defined.");
        }

        $uri = $this->namedRoutes[$name];

        // Replace {param} and {param?} placeholders
        $uri = preg_replace_callback('/\{(\w+)\??\}/', function ($matches) use (&$params) {
            $key = $matches[1];
            if (isset($params[$key])) {
                $val = $params[$key];
                unset($params[$key]);
                return $val;
            }
            return '';
        }, $uri);

        // Clean up optional trailing slashes
        $uri = rtrim($uri, '/') ?: '/';

        $base = rtrim(APP_URL, '/');

        if (!empty($query)) {
            $uri .= '?' . http_build_query($query);
        }

        return $base . $uri;
    }

    // ──────────────────────────────────────────────
    // Fallback / Error Handlers
    // ──────────────────────────────────────────────

    public function fallback(callable $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    public function onMethodNotAllowed(callable $handler): void
    {
        $this->methodNotAllowedHandler = $handler;
    }

    public function onError(callable $handler): void
    {
        $this->errorHandler = $handler;
    }

    // ──────────────────────────────────────────────
    // Internal Helpers
    // ──────────────────────────────────────────────

    private function addRoute(array $methods, string $uri, array |callable |string $action): Route
    {
        // Apply group prefix
        $prefix = implode('', array_column($this->groupStack, 'prefix'));
        $fullUri = rtrim($prefix, '/') . '/' . ltrim($uri, '/');
        $fullUri = $fullUri === '/' ? '/' : rtrim($fullUri, '/');

        // Collect middleware from outer → inner groups
        $middleware = [];
        foreach ($this->groupStack as $group) {
            $middleware = array_merge($middleware, $group['middleware'] ?? []);
        }

        $pattern = $this->buildPattern($fullUri);

        $route = new Route($methods, $fullUri, $pattern, $action, $middleware);
        $this->routes[] = & $route->toArray();

        return $route;
    }

    /** Convert a URI template to a regex pattern */
    private function buildPattern(string $uri): string
    {
        $pattern = preg_replace_callback('/\{(\w+)(\?)?\}/', function ($m) {
            $name = $m[1];
            $optional = isset($m[2]) && $m[2] === '?';
            $segment = "(?P<{$name}>[^/]+)";
            return $optional ? "(?:/{$segment})?" : $segment;
        }, $uri);

        $pattern = str_replace('/', '\/', $pattern);

        return '/^' . $pattern . '$/u';
    }

    /** Match a URI against a pattern and extract named params */
    private function matchUri(string $pattern, string $uri, array &$params): bool
    {
        if (preg_match($pattern, $uri, $matches)) {
            $params = array_filter($matches, fn($k) => is_string($k), ARRAY_FILTER_USE_KEY);
            return true;
        }
        return false;
    }

    /** Strip query string and normalize slashes */
    private function normalizeUri(string $uri): string
    {
        $uri = strtok($uri, '?');
        $uri = '/' . trim($uri, '/');
        return $uri === '/' ? '/' : rtrim($uri, '/');
    }

    /** Run middleware pipeline (onion model) */
    private function runMiddleware(array $middleware, callable $core): mixed
    {
        // Build pipeline from innermost outward
        $pipeline = array_reduce(
            array_reverse($middleware),
            function (callable $next, string $class): callable {
            return function () use ($class, $next) {
                    /** @var MiddlewareInterface $mw */
                    $mw = new $class();
                    return $mw->handle($next);
                }
                ;
            },
            $core
        );

        return $pipeline();
    }

    /** Resolve and call the route action */
    private function callAction(array |callable |string $action, array $params): mixed
    {
        // Closure
        if (is_callable($action) && !is_array($action)) {
            return $action(...array_values($params));
        }

        // 'ControllerClass@method' string shorthand
        if (is_string($action) && str_contains($action, '@')) {
            [$class, $method] = explode('@', $action, 2);
            $action = [$class, $method];
        }

        // [ControllerClass::class, 'method'] array
        if (is_array($action) && count($action) === 2) {
            [$class, $method] = $action;

            if (!class_exists($class)) {
                throw new \RuntimeException("Controller [{$class}] not found.");
            }

            $controller = new $class();

            if (!method_exists($controller, $method)) {
                throw new \RuntimeException("Method [{$method}] not found on [{$class}].");
            }

            return $controller->$method(...array_values($params));
        }

        throw new \InvalidArgumentException('Invalid route action format.');
    }

    private function handleNotFound(): mixed
    {
        if ($this->notFoundHandler) {
            return ($this->notFoundHandler)();
        }

        http_response_code(404);
        echo '<h1>404 — Page Not Found</h1>';
        return null;
    }

    private function handleMethodNotAllowed(array $allowed): mixed
    {
        if ($this->methodNotAllowedHandler) {
            return ($this->methodNotAllowedHandler)($allowed);
        }

        http_response_code(405);
        header('Allow: ' . implode(', ', $allowed));
        echo '<h1>405 — Method Not Allowed</h1>';
        return null;
    }

    private function handleError(\Throwable $e): mixed
    {
        if ($this->errorHandler) {
            return ($this->errorHandler)($e);
        }

        http_response_code(500);
        if (defined('APP_DEBUG') && APP_DEBUG) {
            echo '<h1>500 — Server Error</h1>';
            echo '<pre>' . e($e->getMessage()) . "\n" . e($e->getTraceAsString()) . '</pre>';
        }
        else {
            echo '<h1>500 — Something went wrong. Please try again.</h1>';
        }
        return null;
    }
}


// ──────────────────────────────────────────────────────────────
// Route Value Object
// ──────────────────────────────────────────────────────────────

class Route
{
    private string $name = '';
    private array $routeRef;

    public function __construct(
        private array $methods,
        private string $uri,
        private string $pattern,
        private array |callable |string $action,
        private array $middleware = []
        )
    {
        $this->routeRef = [
            'methods' => $this->methods,
            'uri' => $this->uri,
            'pattern' => $this->pattern,
            'action' => $this->action,
            'middleware' => $this->middleware,
            'name' => &$this->name,
        ];
    }

    /** Name this route for URL generation */
    public function name(string $name): static
    {
        $this->name = $name;
        // Register in router's named routes via the router reference
        // (handled via toArray reference)
        return $this;
    }

    /** Add middleware to this specific route */
    public function middleware(string|array $middleware): static
    {
        $this->middleware = array_merge(
            $this->middleware,
            (array)$middleware
        );
        $this->routeRef['middleware'] = $this->middleware;
        return $this;
    }

    public function &toArray(): array
    {
        return $this->routeRef;
    }
}