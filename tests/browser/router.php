<?php
/*
Equipo: 3
Integrantes:
Gonzalez Padilla Emiliano
Gonzalez Rodarte Ricardo Fabian
Lagunas Villalobos Christofer Abraham
López Moreno Diana Gabriela
Sección: D03
Calendario: 2026B
*/

use Illuminate\Http\Request;

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && str_starts_with($path, '/build/') && ! str_contains($path, '..')) {
    return false;
}

$allowed = [
    'GET' => ['/', '/login', '/menu-principal', '/empleados/crear'],
    'POST' => ['/login', '/logout'],
];

if (! in_array($path, $allowed[$method] ?? [], true)) {
    http_response_code(404);
    exit;
}

define('LARAVEL_START', microtime(true));

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->useEnvironmentPath(getenv('BROWSER_TEST_RUNTIME'));
$app->useStoragePath(getenv('BROWSER_TEST_RUNTIME').'/storage');
$app->usePublicPath(getenv('BROWSER_TEST_RUNTIME').'/public');
$app->handleRequest(Request::capture());
