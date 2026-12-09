<?php
declare(strict_types=1);

namespace TaskFlow\Core;

use RuntimeException;
use InvalidArgumentException;
use TaskFlow\Http\Request;
use TaskFlow\Http\Response;

final class Router
{
    private array $routes = [];

    public function add(
        string $method,
        string $path,
        callable|array $handler
    ): self {
        $method = strtoupper($method);
        $path = '/' . trim($path, '/');

        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'pattern' => $this->compilePattern($path),
            'handler' => $handler
        ];

        return $this;
    }

    public function get(
        string $path,
        callable|array $handler
    ): self {
        return $this->add('GET', $path, $handler);
    }

    public function post(
        string $path,
        callable|array $handler
    ): self {
        return $this->add('POST', $path, $handler);
    }

    private function compilePattern(string $path): string
    {
        $segments = explode('/', trim($path, '/'));
        $patterns = [];
        $names = [];

        foreach ($segments as $segment) {
            if (preg_match(
                '/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/',
                $segment,
                $matches
            )) {
                $name = $matches[1];

                if (isset($names[$name])) {
                    throw new InvalidArgumentException(
                        'Parametru de ruta duplicat.'
                    );
                }

                $names[$name] = true;

                $patterns[] = '(?P<' . $name . '>[^/]+)';
            } else {
                $patterns[] = preg_quote($segment, '#');
            }
        }

        return '#^/' . implode('/', $patterns) . '$#D';
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->getMethod();
        $path = $request->getPath();

        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (!preg_match(
                $route['pattern'],
                $path,
                $matches
            )) {
                continue;
            }

            if (
                $route['method'] !== $method
                && !(
                    $method === 'HEAD'
                    && $route['method'] === 'GET'
                )
            ) {
                $allowedMethods[] = $route['method'];
                continue;
            }

            $params = [];

            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = rawurldecode($value);
                }
            }

            return $this->executeHandler(
                $route['handler'],
                $request,
                $params
            );
        }

        if ($allowedMethods !== []) {
            if (in_array('GET', $allowedMethods, true)) {
                $allowedMethods[] = 'HEAD';
            }

            return Response::html(
                '<h1>405 - Metoda nepermisa</h1>',
                405
            )->setHeader(
                'Allow',
                implode(', ', array_unique($allowedMethods))
            );
        }

        return Response::html(
            '<h1>404 - Pagina nu a fost gasita</h1>',
            404
        );
    }

    private function executeHandler(
        callable|array $handler,
        Request $request,
        array $params
    ): Response {
        if (is_array($handler)) {
            [$controller, $action] = $handler;

            if (is_string($controller)) {
                if (!class_exists($controller)) {
                    throw new RuntimeException(
                        'Controller inexistent.'
                    );
                }

                $controller = new $controller();
            }

            if (!is_callable([$controller, $action])) {
                throw new RuntimeException(
                    'Actiune inexistenta.'
                );
            }

            $result = $controller->$action(
                $request,
                $params
            );
        } else {
            $result = $handler($request, $params);
        }

        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result)) {
            return Response::json($result);
        }

        if (is_string($result)) {
            return Response::html($result);
        }

        throw new RuntimeException(
            'Raspuns invalid de la controller.'
        );
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }
}