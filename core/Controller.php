<?php

namespace Core;

/**
 * AFRITRAVEL Base Controller
 *
 * Provides convenient helpers for:
 *  - Rendering views
 *  - JSON responses
 *  - Redirects
 *  - Input access & validation
 *  - Auth guards
 *  - Flash messaging
 */
abstract class Controller
{
    protected Request $request;
    protected Response $response;

    public function __construct()
    {
        $this->request = new Request();
        $this->response = new Response();
    }

    // ──────────────────────────────────────────────
    // Views
    // ──────────────────────────────────────────────

    /**
     * Render a view template and return the HTML string.
     *
     * @param string $view   Dot-notation path e.g. 'tours.index'
     * @param array  $data   Variables to extract into the view
     * @param int    $status HTTP status code
     */
    protected function view(string $view, array $data = [], int $status = 200): void
    {
        $html = View::render($view, $data);
        $this->response->html($html, $status)->send();
    }

    /**
     * Render with a layout wrapper.
     */
    protected function layout(string $view, array $data = [], string $layout = 'layouts.app', int $status = 200): void
    {
        $html = View::renderWithLayout($view, $data, $layout);
        $this->response->html($html, $status)->send();
    }

    // ──────────────────────────────────────────────
    // JSON
    // ──────────────────────────────────────────────

    protected function json(mixed $data, int $status = 200): void
    {
        $this->response->json($data, $status)->send();
    }

    protected function success(mixed $data = null, string $message = 'Success', int $status = 200): void
    {
        $this->response->success($data, $message, $status)->send();
    }

    protected function error(string $message = 'Error', mixed $errors = null, int $status = 400): void
    {
        $this->response->error($message, $errors, $status)->send();
    }

    // ──────────────────────────────────────────────
    // Redirects
    // ──────────────────────────────────────────────

    protected function redirect(string $url): void
    {
        $this->response->redirect($url);
    }

    protected function redirectBack(): void
    {
        $this->response->redirectBack();
    }

    protected function redirectWithSuccess(string $url, string $message): void
    {
        Session::flash('success', $message);
        $this->response->redirect($url);
    }

    protected function redirectWithError(string $url, string $message, array $oldInput = []): void
    {
        Session::flash('error', $message);
        if ($oldInput) {
            Session::flashOld($oldInput);
        }
        $this->response->redirect($url);
    }

    // ──────────────────────────────────────────────
    // Input
    // ──────────────────────────────────────────────

    protected function input(string $key, mixed $default = null): mixed
    {
        return $this->request->input($key, $default);
    }

    protected function all(array $only = []): array
    {
        return $this->request->all($only);
    }

    protected function only(string...$keys): array
    {
        return $this->request->only(...$keys);
    }

    protected function string(string $key, string $default = ''): string
    {
        return $this->request->string($key, $default);
    }

    protected function integer(string $key, int $default = 0): int
    {
        return $this->request->integer($key, $default);
    }

    protected function boolean(string $key, bool $default = false): bool
    {
        return $this->request->boolean($key, $default);
    }

    // ──────────────────────────────────────────────
    // Validation
    // ──────────────────────────────────────────────

    /**
     * Validate incoming request data.
     * Returns validated data or redirects back with errors.
     *
     * @param array $rules  ['field' => 'required|email|max:255']
     */
    protected function validate(array $rules, ?array $data = null): array
    {
        $data = $data ?? $this->request->all();
        $errors = Validator::validate($data, $rules);

        if (!empty($errors)) {
            if ($this->request->expectsJson()) {
                $this->response->error('Validation failed.', $errors, 422)->send();
            }

            Session::flash('errors', $errors);
            Session::flashOld($data);
            $this->response->redirectBack();
        }

        return $data;
    }

    // ──────────────────────────────────────────────
    // Auth Guards
    // ──────────────────────────────────────────────

    protected function authUser(): ?array
    {
        return Auth::user();
    }

    protected function requireAuth(): void
    {
        Auth::requireAuth();
    }

    protected function requireRole(string $role): void
    {
        Auth::requireRole($role);
    }

    protected function requireAdmin(): void
    {
        $this->requireRole('admin');
    }

    protected function requireOperator(): void
    {
        $this->requireRole('operator');
    }

    // ──────────────────────────────────────────────
    // Abort Helpers
    // ──────────────────────────────────────────────

    protected function abort(int $code, string $message = ''): never
    {
        http_response_code($code);
        if ($this->request->expectsJson()) {
            $this->response->json(['success' => false, 'message' => $message ?: "HTTP {$code}"], $code)->send();
        }
        exit($message ?: "Error {$code}");
    }

    protected function abort404(string $message = 'Not Found'): never
    {
        $this->abort(404, $message);
    }

    protected function abort403(string $message = 'Forbidden'): never
    {
        $this->abort(403, $message);
    }

    // ──────────────────────────────────────────────
    // Pagination
    // ──────────────────────────────────────────────

    protected function page(): int
    {
        return $this->request->page();
    }

    protected function perPage(int $default = ITEMS_PER_PAGE): int
    {
        return $this->request->perPage($default);
    }
}