<?php
declare(strict_types=1);

namespace TaskFlow\Middleware;

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;
use TaskFlow\Service\AuthService;

final class RoleMiddleware
{
    public function __construct(
        private ?AuthService $auth = null
    ) {
    }

    public function handle(
        Request $request,
        array $params,
        callable $next,
        array $allowedRoles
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

        foreach ($allowedRoles as $role) {
            if (
                is_string($role)
                && $auth->hasRole($role)
            ) {
                return $next($request, $params);
            }
        }

        if (str_starts_with($request->getPath(), '/api/')) {
            return Response::json([
                'error' => 'Acces interzis.'
            ], 403);
        }

        return Response::html(
            '<h1>403 - Nu ai permisiunea necesara.</h1>',
            403
        );
    }
}
