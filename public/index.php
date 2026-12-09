<?php
declare(strict_types=1);

use TaskFlow\Core\Router;
use TaskFlow\Http\Request;
use TaskFlow\Http\Response;

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

require dirname(__DIR__) . '/vendor/autoload.php';

try {
    $router = new Router();

    require dirname(__DIR__) . '/config/routes.php';

    $request = Request::capture();

    $response = $router->dispatch($request);

    $response->send();

} catch (Throwable $exception) {
    error_log($exception->__toString());

    Response::html(
        '<!DOCTYPE html>
        <html lang="ro">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport"
                  content="width=device-width, initial-scale=1">
            <title>TaskFlow - Eroare</title>
            <style>
                body {
                    margin: 0;
                    min-height: 100vh;
                    display: grid;
                    place-items: center;
                    background: #0f172a;
                    color: #f8fafc;
                    font-family: Arial, sans-serif;
                }
                .card {
                    padding: 40px;
                    max-width: 500px;
                    background: #1e293b;
                    border-radius: 16px;
                    text-align: center;
                }
                h1 { color: #fca5a5; }
                a { color: #a5b4fc; }
            </style>
        </head>
        <body>
            <div class="card">
                <h1>TaskFlow</h1>
                <h2>Eroare interna - HTTP 500</h2>
                <p>A aparut o problema la procesarea cererii.</p>
                <a href="/">Inapoi la Dashboard</a>
            </div>
        </body>
        </html>',
        500
    )->send();
}