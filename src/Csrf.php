<?php

declare(strict_types=1);

namespace Micro;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . self::token() . '">';
    }

    public static function verify(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
    }

    /** Middleware: rejects state changing requests without a valid token. */
    public static function middleware(): callable
    {
        return function (Request $req, callable $next): Response {
            if (in_array($req->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                $token = $req->input('_token') ?? $req->header('x-csrf-token');
                if (!self::verify($token)) {
                    return Response::html('<h1>419</h1><p>Your session expired. Please go back and try again.</p>', 419);
                }
            }
            return $next($req);
        };
    }
}
