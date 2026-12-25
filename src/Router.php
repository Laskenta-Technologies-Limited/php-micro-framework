<?php

declare(strict_types=1);

namespace Micro;

/**
 * Routes such as /tasks/{id} or /users/{id:\d+}, route groups and middleware.
 * A handler is a closure or [ControllerClass::class, 'method'].
 * Middleware is a callable fn(Request $req, callable $next): Response.
 */
final class Router
{
    private array $routes = [];
    private array $groupStack = [];

    public function get(string $path, callable|array $handler, array $middleware = []): self
    {
        return $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|array $handler, array $middleware = []): self
    {
        return $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, callable|array $handler, array $middleware = []): self
    {
        return $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, callable|array $handler, array $middleware = []): self
    {
        return $this->add('DELETE', $path, $handler, $middleware);
    }

    public function group(string $prefix, callable $define, array $middleware = []): void
    {
        $this->groupStack[] = ['prefix' => $prefix, 'middleware' => $middleware];
        $define($this);
        array_pop($this->groupStack);
    }

    public function add(string $method, string $path, callable|array $handler, array $middleware = []): self
    {
        $prefix = '';
        $groupMiddleware = [];
        foreach ($this->groupStack as $group) {
            $prefix .= rtrim($group['prefix'], '/');
            $groupMiddleware = array_merge($groupMiddleware, $group['middleware']);
        }
        $full = '/' . trim($prefix . '/' . trim($path, '/'), '/');
        $this->routes[] = [
            'method' => $method,
            'path' => $full,
            'regex' => $this->compile($full),
            'handler' => $handler,
            'middleware' => array_merge($groupMiddleware, $middleware),
        ];
        return $this;
    }

    private function compile(string $path): string
    {
        $regex = preg_replace_callback('#\{(\w+)(?::([^}]+))?\}#', function ($m) {
            $pattern = $m[2] ?? '[^/]+';
            return '(?P<' . $m[1] . '>' . $pattern . ')';
        }, $path);
        return '#^' . $regex . '$#';
    }

    public function dispatch(Request $request): Response
    {
        $path = '/' . trim($request->path, '/');
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            if ($route['method'] !== $request->method && !($request->method === 'HEAD' && $route['method'] === 'GET')) {
                $allowed[] = $route['method'];
                continue;
            }
            $request->params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            return $this->runPipeline($route, $request);
        }
        if ($allowed) {
            return Response::json(['error' => 'Method not allowed'], 405)->withHeader('Allow', implode(', ', array_unique($allowed)));
        }
        return $request->wantsJson()
            ? Response::json(['error' => 'Not found'], 404)
            : Response::html('<h1>404</h1><p>Page not found.</p>', 404);
    }

    private function runPipeline(array $route, Request $request): Response
    {
        $handler = $route['handler'];
        $core = function (Request $req) use ($handler): Response {
            if (is_array($handler) && is_string($handler[0])) {
                $handler = [new $handler[0](), $handler[1]];
            }
            $result = $handler($req);
            if ($result instanceof Response) {
                return $result;
            }
            return is_array($result) ? Response::json($result) : Response::html((string) $result);
        };
        $pipeline = array_reduce(
            array_reverse($route['middleware']),
            fn (callable $next, callable $mw) => fn (Request $req) => $mw($req, $next),
            $core
        );
        return $pipeline($request);
    }

    public function routes(): array
    {
        return array_map(fn ($r) => $r['method'] . ' ' . $r['path'], $this->routes);
    }
}
