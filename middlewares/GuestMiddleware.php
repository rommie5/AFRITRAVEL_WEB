<?php

namespace Middlewares;

use Core\Auth;

/**
 * Redirect authenticated users away from guest-only pages (login, register).
 */
class GuestMiddleware
{
    public function handle(callable $next): mixed
    {
        if (Auth::check()) {
            header('Location: /');
            exit;
        }

        return $next();
    }
}