<?php

declare(strict_types=1);

namespace App;

use Micro\Database;

final class Migrations
{
    public static function run(Database $db): void
    {
        $driver = $db->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME);
        $id = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS tasks (
            id $id,
            title VARCHAR(120) NOT NULL,
            priority VARCHAR(10) NOT NULL DEFAULT 'normal',
            done INTEGER NOT NULL DEFAULT 0,
            created_at VARCHAR(25) NOT NULL
        )");
    }
}
