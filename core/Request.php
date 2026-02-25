<?php

namespace Core;

/**
 * AFRITRAVEL Request
 *
 * Wraps the incoming HTTP request:
 *  - GET / POST / JSON body / FILES / COOKIES / HEADERS / SERVER
 *  - Input sanitization & validation helpers
 *  - File upload access
 *  - IP detection (proxy-aware)
 *  - AJAX / JSON detection
 */
class Request
{
    private array $query; // $_GET
    private array $body; // $_POST  or  JSON body
    private array $files; // $_FILES
    private array $cookies; // $_COOKIE
    private array $server; // $_SERVER
    private array $headers; // Parsed HTTP headers
    private string $method;
    private string $uri;
    private string $rawBody;

    public function __construct()
    {
        $this->query = $_GET ?? [];
        $this->files = $_FILES ?? [];
        $this->cookies = $_COOKIE ?? [];
        $this->server = $_SERVER ?? [];
        $this->method = strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
        $this->uri = $this->server['REQUEST_URI'] ?? '/';
        $this->rawBody = file_get_contents('php://input') ?: '';
        $this->headers = $this->parseHeaders();

        // Prefer JSON body over $_POST when Content-Type is application/json
        if ($this->isJson()) {
            $decoded = json_decode($this->rawBody, true);
            $this->body = is_array($decoded) ? $decoded : [];
        }
        else {
            $this->body = $_POST ?? [];
        }
    }

    // ──────────────────────────────────────────────
    // HTTP Method
    // ──────────────────────────────────────────────

    public function method(): string
    {
        return $this->method;
    }

    public function isGet(): bool
    {
        return $this->method === 'GET';
    }
    public function isPost(): bool
    {
        return $this->method === 'POST';
    }
    public function isPut(): bool
    {
        return $this->method === 'PUT';
    }
    public function isPatch(): bool
    {
        return $this->method === 'PATCH';
    }
    public function isDelete(): bool
    {
        return $this->method === 'DELETE';
    }

    public function isAjax(): bool
    {
        return strtolower($this->header('X-Requested-With', '')) === 'xmlhttprequest';
    }

    public function isJson(): bool
    {
        $ct = $this->header('Content-Type', '');
        return str_contains($ct, 'application/json');
    }

    public function expectsJson(): bool
    {
        return $this->isAjax() || $this->isJson() ||
            str_contains($this->header('Accept', ''), 'application/json');
    }

    // ──────────────────────────────────────────────
    // URI / Path
    // ──────────────────────────────────────────────

    public function uri(): string
    {
        return $this->uri;
    }

    public function path(): string
    {
        return strtok($this->uri, '?') ?: '/';
    }

    public function fullUrl(): string
    {
        $scheme = $this->isSecure() ? 'https' : 'http';
        return $scheme . '://' . $this->host() . $this->uri;
    }

    public function host(): string
    {
        return $this->server['HTTP_HOST'] ?? 'localhost';
    }

    public function isSecure(): bool
    {
        return (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off')
            || ($this->server['SERVER_PORT'] ?? 80) == 443;
    }

    // ──────────────────────────────────────────────
    // Input: GET, POST / JSON body, merged
    // ──────────────────────────────────────────────

    /**
     * Get a value from POST body or GET query string.
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    /**
     * Get all input (merged GET + body), with optional whitelist.
     */
    public function all(array $only = []): array
    {
        $merged = array_merge($this->query, $this->body);
        return empty($only) ? $merged : array_intersect_key($merged, array_flip($only));
    }

    /**
     * Get only the specified keys from input.
     */
    public function only(string...$keys): array
    {
        $merged = array_merge($this->query, $this->body);
        return array_intersect_key($merged, array_flip($keys));
    }

    /**
     * Get all input except the specified keys.
     */
    public function except(string...$keys): array
    {
        $merged = array_merge($this->query, $this->body);
        return array_diff_key($merged, array_flip($keys));
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->body) || array_key_exists($key, $this->query);
    }

    public function filled(string $key): bool
    {
        $val = $this->input($key);
        return $val !== null && $val !== '';
    }

    /**
     * Get and sanitize a string input (strips tags, trims whitespace).
     */
    public function string(string $key, string $default = ''): string
    {
        $val = $this->input($key, $default);
        return sanitize((string)$val);
    }

    /**
     * Get and cast input to integer.
     */
    public function integer(string $key, int $default = 0): int
    {
        return (int)($this->input($key, $default));
    }

    /**
     * Get and cast input to float.
     */
    public function float(string $key, float $default = 0.0): float
    {
        return (float)($this->input($key, $default));
    }

    /**
     * Get a boolean input value.
     * Truthy: '1', 'true', 'on', 'yes'
     */
    public function boolean(string $key, bool $default = false): bool
    {
        $val = $this->input($key);
        if ($val === null)
            return $default;
        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    // ──────────────────────────────────────────────
    // Query String
    // ──────────────────────────────────────────────

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function queryAll(): array
    {
        return $this->query;
    }

    // ──────────────────────────────────────────────
    // File Uploads
    // ──────────────────────────────────────────────

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function hasFile(string $key): bool
    {
        return isset($this->files[$key]) && $this->files[$key]['error'] === UPLOAD_ERR_OK;
    }

    public function allFiles(): array
    {
        return $this->files;
    }

    // ──────────────────────────────────────────────
    // Headers
    // ──────────────────────────────────────────────

    public function header(string $name, mixed $default = null): mixed
    {
        // Normalize to Title-Case with dashes
        $key = strtolower(str_replace('-', '_', $name));
        return $this->headers[$key] ?? $default;
    }

    public function bearerToken(): ?string
    {
        $auth = $this->header('Authorization', '');
        if (str_starts_with($auth, 'Bearer ')) {
            return substr($auth, 7);
        }
        return null;
    }

    // ──────────────────────────────────────────────
    // Cookies
    // ──────────────────────────────────────────────

    public function cookie(string $key, mixed $default = null): mixed
    {
        return $this->cookies[$key] ?? $default;
    }

    // ──────────────────────────────────────────────
    // IP Address
    // ──────────────────────────────────────────────

    /**
     * Get the client IP address.
     * Checks proxy headers in order of trustworthiness.
     */
    public function ip(): string
    {
        $candidates = [
            'HTTP_CF_CONNECTING_IP', // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR',
        ];

        foreach ($candidates as $key) {
            if (!empty($this->server[$key])) {
                // X-Forwarded-For can be a comma-separated list
                $ip = trim(explode(',', $this->server[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return $this->server['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    // ──────────────────────────────────────────────
    // User Agent
    // ──────────────────────────────────────────────

    public function userAgent(): string
    {
        return $this->server['HTTP_USER_AGENT'] ?? '';
    }

    // ──────────────────────────────────────────────
    // Raw Body
    // ──────────────────────────────────────────────

    public function rawBody(): string
    {
        return $this->rawBody;
    }

    // ──────────────────────────────────────────────
    // Pagination Helpers
    // ──────────────────────────────────────────────

    public function page(): int
    {
        return max(1, $this->integer('page', 1));
    }

    public function perPage(int $default = ITEMS_PER_PAGE, int $max = 100): int
    {
        return min($max, max(1, $this->integer('per_page', $default)));
    }

    // ──────────────────────────────────────────────
    // Internal
    // ──────────────────────────────────────────────

    private function parseHeaders(): array
    {
        $headers = [];

        foreach ($this->server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $normalised = strtolower(substr($key, 5));
                $headers[$normalised] = $value;
            }
            elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH', 'CONTENT_MD5'], true)) {
                $headers[strtolower($key)] = $value;
            }
        }

        return $headers;
    }
}