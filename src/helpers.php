<?php

declare(strict_types=1);

/** Escape output for HTML. Use it for every variable you print in a view. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function flash(?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'] = $message;
        return null;
    }
    $msg = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return $msg;
}

function env(string $key, mixed $default = null): mixed
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}
