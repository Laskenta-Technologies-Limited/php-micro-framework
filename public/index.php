<?php

declare(strict_types=1);

use App\Services;
use Micro\Request;
use Micro\Response;
use Micro\Router;

$config = require dirname(__DIR__) . '/bootstrap.php';
Services::$config = $config;

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

$router = new Router();
(require dirname(__DIR__) . '/app/routes.php')($router);

try {
    $response = $router->dispatch(Request::fromGlobals());
} catch (Throwable $e) {
    error_log((string) $e);
    $message = $config['debug'] ? '<pre>' . e((string) $e) . '</pre>' : '<p>Something went wrong.</p>';
    $response = Response::html('<h1>500</h1>' . $message, 500);
}

$response
    ->withHeader('X-Content-Type-Options', 'nosniff')
    ->withHeader('X-Frame-Options', 'SAMEORIGIN')
    ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
    ->send();
