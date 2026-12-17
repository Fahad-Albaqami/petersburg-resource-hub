<?php

declare(strict_types=1);

use App\App;
use App\Config;
use App\Data\Database;
use App\Http\Request;
use App\Http\Response;
use App\Http\Session;

// With PHP's built-in server, let real files such as the stylesheet load directly.
if (PHP_SAPI === 'cli-server') {
    $file = realpath(__DIR__ . rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)));
    if ($file !== false && is_file($file) && str_starts_with($file, __DIR__ . '/') && !str_ends_with($file, '.php')) {
        return false;
    }
}

require dirname(__DIR__) . '/src/bootstrap.php';

ini_set('display_errors', '0');
$config = Config::fromEnvironment(dirname(__DIR__));

try {
    $app = new App(Database::connect($config), Session::start(), $config->uploadDir);
    $response = $app->handle(Request::fromGlobals());
} catch (Throwable $error) {
    // Details go to the server log. Visitors only see them when APP_DEBUG=1.
    error_log((string) $error);
    $detail = $config->debug ? '<pre>' . e($error) . '</pre>' : '';
    $response = new Response("<!doctype html><title>Something broke</title><h1>Something broke on our side</h1><p>Try again in a few minutes.</p>$detail", 500);
}

$response->send();
