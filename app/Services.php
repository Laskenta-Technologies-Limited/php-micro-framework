<?php

declare(strict_types=1);

namespace App;

use Micro\Database;
use Micro\View;

/** A tiny service locator so controllers stay simple. */
final class Services
{
    private static ?Database $db = null;
    private static ?View $view = null;
    public static array $config = [];

    public static function db(): Database
    {
        if (self::$db === null) {
            self::$db = new Database(self::$config['db_dsn'], self::$config['db_user'], self::$config['db_password']);
            Migrations::run(self::$db);
        }
        return self::$db;
    }

    public static function setDb(Database $db): void
    {
        self::$db = $db;
        Migrations::run($db);
    }

    public static function view(): View
    {
        return self::$view ??= new View(dirname(__DIR__) . '/app/views');
    }
}
