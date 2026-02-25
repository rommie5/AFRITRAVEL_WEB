<?php

namespace Middlewares;

use Core\Auth;
use Core\Request;

/**
 * Require the user to have an active approved operator account.
 */
class OperatorMiddleware
{
    public function handle(callable $next): mixed
    {
        $user = Auth::user();

        if (!Auth::isOperator() && !Auth::isAdmin()) {
            $request = new Request();

            if ($request->expectsJson()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Operator access required.']);
                exit;
            }

            header('Location: /become-operator');
            exit;
        }

        // Check operator is approved (not just any operator role)
        if (!Auth::isAdmin()) {
            $pdo = db();
            $stmt = $pdo->prepare(
                'SELECT status FROM operators WHERE user_id = ? LIMIT 1'
            );
            $stmt->execute([$user['id']]);
            $operator = $stmt->fetch();

            if (!$operator || $operator['status'] !== 'approved') {
                $request = new Request();
                if ($request->expectsJson()) {
                    http_response_code(403);
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => false,
                        'message' => 'Your operator account is pending approval.',
                    ]);
                    exit;
                }
                header('Location: /become-operator/pending');
                exit;
            }
        }

        return $next();
    }
}