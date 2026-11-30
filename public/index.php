<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

// Normalize only Apache rewrites that expose the internal /public/index.php suffix.
// Conventional public document roots and the local PHP server use /index.php and remain unchanged.
foreach (['SCRIPT_NAME', 'PHP_SELF'] as $key) {
    $scriptPath = $_SERVER[$key] ?? null;

    if (is_string($scriptPath) && str_contains($scriptPath, '/public/index.php')) {
        $_SERVER[$key] = str_replace('/public/index.php', '/index.php', $scriptPath);
    }
}

$app->handleRequest(Request::capture());
