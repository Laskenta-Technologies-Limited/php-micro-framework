<?php

declare(strict_types=1);

// Works with Composer, and without it on shared hosting.
if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    spl_autoload_register(function (string $class): void {
        $map = ['Micro\\' => __DIR__ . '/src/', 'App\\' => __DIR__ . '/app/'];
        foreach ($map as $prefix => $dir) {
            if (str_starts_with($class, $prefix)) {
                $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($file)) {
                    require $file;
                }
            }
        }
    });
    require_once __DIR__ . '/src/helpers.php';
}

$config = require __DIR__ . '/config.php';

return $config;
