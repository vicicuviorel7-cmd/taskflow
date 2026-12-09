<?php
declare(strict_types=1);

namespace TaskFlow\Middleware;

use TaskFlow\Http\Request;
use TaskFlow\Http\Response;

final class SecurityHeaders
{
    public function apply(Response $response): Response
    {
        return $response
            ->setHeader(
                'X-Content-Type-Options',
                'nosniff'
            )
            ->setHeader(
                'X-Frame-Options',
                'DENY'
            )
            ->setHeader(
                'Referrer-Policy',
                'strict-origin-when-cross-origin'
            )
            ->setHeader(
                'Cache-Control',
                'no-store'
            );
    }

    public function handle(
        Request $request,
        array $params,
        callable $next
    ): Response {
        $response = $next($request, $params);

        return $this->apply($response);
    }
}
