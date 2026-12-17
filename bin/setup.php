<?php

declare(strict_types=1);

// Creates the tables, and adds the sample listings if there are no resources yet.
// Safe to run more than once. Waits for the database, because Docker may still be starting it.

use App\Config;
use App\Data\Database;
use App\Data\Resources;

require dirname(__DIR__) . '/src/bootstrap.php';

$config = Config::fromEnvironment(dirname(__DIR__));
for ($try = 1; ; $try++) {
    try {
        $pdo = Database::connect($config);
        break;
    } catch (PDOException $error) {
        if ($try >= 30) {
            fwrite(STDERR, "Cannot reach the database: {$error->getMessage()}\n");
            exit(1);
        }
        sleep(1);
    }
}

Database::createTables($pdo);
if ((new Resources($pdo))->count() === 0) {
    Database::addSampleResources($pdo);
}
echo "Database is ready.\n";
