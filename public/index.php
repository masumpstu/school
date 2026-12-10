<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

if (! file_exists(__DIR__.'/../vendor/autoload.php')) {
    http_response_code(500);
    exit('vendor folder missing. Please upload the full ZIP (it includes vendor).');
}

require __DIR__.'/../vendor/autoload.php';

// First run on a fresh server: create .env with a random APP_KEY so the web installer can start.
$envFile = __DIR__.'/../.env';
if (! file_exists($envFile) && file_exists(__DIR__.'/../.env.example')) {
    $env = file_get_contents(__DIR__.'/../.env.example');
    $env = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), $env);
    @file_put_contents($envFile, $env);
}

(require_once __DIR__.'/../bootstrap/app.php')
    ->handleRequest(Request::capture());
