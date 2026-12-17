<?php

declare(strict_types=1);

namespace App\Data;

use App\Config;
use PDO;
use RuntimeException;

final class Database
{
    public static function connect(Config $config): PDO
    {
        $pdo = new PDO($config->dsn, $config->dbUser, $config->dbPassword, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        if (self::driver($pdo) === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 3000');
        }

        return $pdo;
    }

    public static function createTables(PDO $pdo): void
    {
        self::runFile($pdo, 'schema.' . self::driver($pdo) . '.sql');
    }

    public static function addSampleResources(PDO $pdo): void
    {
        self::runFile($pdo, 'seed.sql');
    }

    public static function driver(PDO $pdo): string
    {
        return (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    private static function runFile(PDO $pdo, string $name): void
    {
        $sql = file_get_contents(dirname(__DIR__, 2) . '/database/' . $name);
        if ($sql === false) {
            throw new RuntimeException("Cannot read database/$name");
        }
        // Every statement in our SQL files ends with a semicolon at the end of a line.
        foreach (preg_split('/;\s*$/m', $sql) ?: [] as $statement) {
            if (trim($statement) !== '') {
                $pdo->exec($statement);
            }
        }
    }
}
