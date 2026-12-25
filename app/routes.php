<?php

declare(strict_types=1);

use App\Controllers\ApiController;
use App\Controllers\TaskController;
use Micro\Csrf;
use Micro\Response;
use Micro\Router;

return function (Router $router): void {
    $router->get('/', fn () => Response::redirect('tasks'));

    $router->group('/tasks', function (Router $r) {
        $r->get('/', [TaskController::class, 'index']);
        $r->post('/', [TaskController::class, 'store']);
        $r->post('/{id:\d+}/toggle', [TaskController::class, 'toggle']);
        $r->post('/{id:\d+}/delete', [TaskController::class, 'destroy']);
    }, [Csrf::middleware()]);

    $router->group('/api', function (Router $r) {
        $r->get('/tasks', [ApiController::class, 'list']);
        $r->get('/tasks/{id:\d+}', [ApiController::class, 'show']);
        $r->post('/tasks', [ApiController::class, 'create']);
        $r->get('/health', fn () => ['status' => 'ok', 'php' => PHP_VERSION]);
    });
};
