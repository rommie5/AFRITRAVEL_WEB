<?php

namespace Core;

/**
 * AFRITRAVEL Response
 *
 * Builds and sends HTTP responses:
 *  - HTML page renders
 *  - JSON API responses
 *  - Redirects (temporary & permanent)
 *  - File downloads
 *  - Security header injection
 *  - Cookie management
 */
class Response
{
    private int $statusCode = 200;
    private array $headers = [];
    private string $body = '';

    // ──────────────────────────────────────────────
    // Status
    // ──────────────────────────────────────────────

    public function setStatus(int $code): static
    {
        $this->statusCode = $code;
        return $this;
    }

    public function getStatus(): int
    {
        return $this->statusCode;
    }

    // ──────────────────────────────────────────────
    // Headers
    // ──────────────────────────────────────────────

    public function setHeader(string $name, string $value): static
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function withHeaders(array $headers): static
    {
        foreach ($headers as $name => $value) {
            $this->setHeader($name, $value);
        }
        return $this;
    }

    // ──────────────────────────────────────────────
    // HTML Response
    // ──────────────────────────────────────────────

    public function html(string $content, int $status = 200): static
    {
        $this->statusCode = $status;
        $this->body = $content;
        $this->setHeader('Content-Type', 'text/html; charset=UTF-8');
        return $this;
    }

    // ──────────────────────────────────────────────
    // JSON Response
    // ──────────────────────────────────────────────

    public function json(mixed $data, int $status = 200): static
    {
        $this->statusCode = $status;
        $this->body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        $this->setHeader('Content-Type', 'application/json; charset=UTF-8');
        return $this;
    }

    /** Standard API success envelope */
    public function success(mixed $data = null, string $message = 'Success', int $status = 200): static
    {
        return $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /** Standard API error envelope */
    public function error(string $message = 'Error', mixed $errors = null, int $status = 400): static
    {
        return $this->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }

    // ──────────────────────────────────────────────
    // Redirects
    // ──────────────────────────────────────────────

    public function redirect(string $url, int $status = 302): never
    {
        $this->applySecurityHeaders();
        http_response_code($status);
        header('Location: ' . $url, true, $status);
        exit;
    }

    public function redirectBack(string $fallback = '/'): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? $fallback;
        $this->redirect($referer);
    }

    public function redirectToRoute(string $name, array $params = []): never
    {
        global $router;
        $url = $router->route($name, $params);
        $this->redirect($url);
    }

    // ──────────────────────────────────────────────
    // File Download
    // ──────────────────────────────────────────────

    public function download(string $filePath, string $fileName = '', int $status = 200): never
    {
        if (!file_exists($filePath)) {
            http_response_code(404);
            exit('File not found.');
        }

        $fileName = $fileName ?: basename($filePath);

        $this->applySecurityHeaders();
        http_response_code($status);
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . addslashes($fileName) . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');

        readfile($filePath);
        exit;
    }

    // ──────────────────────────────────────────────
    // Cookies
    // ──────────────────────────────────────────────

    public function setCookie(
        string $name,
        string $value,
        int $expireSeconds = 0,
        string $path = '/',
        string $domain = '',
        bool $secure = false,
        bool $httpOnly = true,
        string $sameSite = 'Lax'
        ): static
    {
        $options = [
            'expires' => $expireSeconds > 0 ? time() + $expireSeconds : 0,
            'path' => $path,
            'domain' => $domain,
            'secure' => $secure || (defined('APP_ENV') && APP_ENV === 'production'),
            'httponly' => $httpOnly,
            'samesite' => $sameSite,
        ];
        setcookie($name, $value, $options);
        return $this;
    }

    public function deleteCookie(string $name, string $path = '/'): static
    {
        return $this->setCookie($name, '', -3600, $path);
    }

    // ──────────────────────────────────────────────
    // No-Cache / Cache-Control
    // ──────────────────────────────────────────────

    public function noCache(): static
    {
        return $this->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function cache(int $seconds): static
    {
        return $this->withHeaders([
            'Cache-Control' => "public, max-age={$seconds}",
            'Expires' => gmdate('D, d M Y H:i:s', time() + $seconds) . ' GMT',
        ]);
    }

    // ──────────────────────────────────────────────
    // Send
    // ──────────────────────────────────────────────

    /**
     * Finalize and send the response to the client.
     */
    public function send(): never
    {
        $this->applySecurityHeaders();

        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}", true);
        }

        echo $this->body;
        exit;
    }

    // ──────────────────────────────────────────────
    // Security Headers
    // ──────────────────────────────────────────────

    private function applySecurityHeaders(): void
    {
        if (defined('SECURITY_HEADERS') && is_array(SECURITY_HEADERS)) {
            foreach (SECURITY_HEADERS as $name => $value) {
                if (!isset($this->headers[$name])) {
                    header("{$name}: {$value}", true);
                }
            }
        }
    }

    // ──────────────────────────────────────────────
    // Static Shortcuts
    // ──────────────────────────────────────────────

    public static function make(int $status = 200): static
    {
        return (new static ())->setStatus($status);
    }

    public static function notFound(string $message = 'Not Found'): static
    {
        return (new static ())->json(['success' => false, 'message' => $message], 404);
    }

    public static function unauthorized(string $message = 'Unauthorized'): static
    {
        return (new static ())->json(['success' => false, 'message' => $message], 401);
    }

    public static function forbidden(string $message = 'Forbidden'): static
    {
        return (new static ())->json(['success' => false, 'message' => $message], 403);
    }

    public static function serverError(string $message = 'Server Error'): static
    {
        return (new static ())->json(['success' => false, 'message' => $message], 500);
    }
}