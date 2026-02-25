<?php

namespace Middlewares;

use Core\Auth;
use Core\Request;

/**
 * Require the user to have an 'admin' or 'super_admin' role.
 */
class AdminMiddleware
{
    public function handle(callable $next): mixed
    {
        if (!Auth::isAdmin()) {
            $request = new Request();

            if ($request->expectsJson()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Forbidden. Admin access required.']);
                exit;
            }

            http_response_code(403);
            exit('403 — Forbidden: Admin access required.');
        }

        return $next();
    }
}