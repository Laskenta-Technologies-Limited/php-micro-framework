<?php

return [
    'app_name' => getenv('APP_NAME') ?: 'Micro Tasks',
    'debug' => (getenv('APP_DEBUG') ?: 'true') === 'true',
    // SQLite by default; for MySQL use 'mysql:host=127.0.0.1;dbname=app;charset=utf8mb4'
    'db_dsn' => getenv('DB_DSN') ?: 'sqlite:' . __DIR__ . '/storage/app.sqlite',
    'db_user' => getenv('DB_USER') ?: null,
    'db_password' => getenv('DB_PASSWORD') ?: null,
];
