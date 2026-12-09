<?php
declare(strict_types=1);

namespace TaskFlow\Middleware;

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Service\AuthService;

final class AuthMiddleware
{
    public function __construct(
        private ?AuthService $auth = null
    ) {
    }

    public function handle(
        Request $request,
        array $params,
        callable $next
    ): Response {
        $auth = $this->auth ?? new AuthService();

        if (!$auth->check()) {
            if (str_starts_with($request->getPath(), '/api/')) {
                return Response::json([
                    'error' => 'Autentificare necesara.'
                ], 401);
            }

            return Response::redirect('/login');
        }

        return $next($request, $params);
    }
}
