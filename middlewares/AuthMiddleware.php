<?php

namespace Middlewares;

use Core\Auth;
use Core\Session;
use Core\Request;

/**
 * Redirect unauthenticated users to login.
 */
class AuthMiddleware
{
    public function handle(callable $next): mixed
    {
        if (Auth::guest()) {
            $request = new Request();

            if ($request->expectsJson()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Unauthenticated.']);
                exit;
            }

            Session::flash('error', 'Please login to continue.');
            Session::set('intended_url', $_SERVER['REQUEST_URI'] ?? '/');
            header('Location: /login');
            exit;
        }

        // Enforce active status
        $user = Auth::user();
        if (in_array($user['status'] ?? '', ['suspended', 'banned'], true)) {
            Auth::logout();
            Session::flash('error', 'Your account has been ' . $user['status'] . '. Please contact support.');
            header('Location: /login');
            exit;
        }

        return $next();
    }
}