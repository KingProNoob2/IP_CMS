<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../src/Autoloader.php';

use App\Config;
use App\Controllers\AttachmentController;
use App\Controllers\AuthController;
use App\Controllers\CredentialsController;
use App\Controllers\NovinkyController;
use App\Controllers\ZvirataController;
use App\Router;

Config::load();

// Central Exception / Error Handler
set_exception_handler(function (Throwable $e): void {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');

    $isDev = Config::get('APP_ENV', 'development') !== 'production';

    $payload = [
        'error'   => 'internal_error',
        'message' => 'An unexpected server error occurred.',
    ];

    if ($isDev) {
        $payload['debug'] = [
            'exception' => get_class($e),
            'message'   => $e->getMessage(),
            'file'      => $e->getFile(),
            'line'      => $e->getLine(),
            'trace'     => explode("\n", $e->getTraceAsString()),
        ];
    }

    error_log("[CMS-API] Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
});

// Front Controller / Router
$router = new Router();

// ==========================================
// 1. Authentication Routes (Public)
// ==========================================
$router->add('POST', '/api/auth/login', function () {
    (new AuthController())->login();
});
$router->add('POST', '/api/auth/logout', function () {
    (new AuthController())->logout();
});

// ==========================================
// 2. Public Read Endpoints (GET is open)
// ==========================================
$router->add('GET', '/api/novinky', function () {
    (new NovinkyController())->index();
});
$router->add('GET', '/api/novinky/{uid}', function (string $uid) {
    (new NovinkyController())->show($uid);
});

$router->add('GET', '/api/zvirata', function () {
    (new ZvirataController())->index();
});
$router->add('GET', '/api/zvirata/{uid}', function (string $uid) {
    (new ZvirataController())->show($uid);
});

$router->add('GET', '/api/attachments/{filename}', function (string $filename) {
    (new AttachmentController())->serve($filename);
});

// ==========================================
// 3. Protected Write Endpoints (Require Bearer Token)
// ==========================================

// Novinky (Protected)
$router->add('POST', '/api/novinky', function () {
    AuthController::requireAuth();
    (new NovinkyController())->store();
});
$router->add('PUT', '/api/novinky/{uid}', function (string $uid) {
    AuthController::requireAuth();
    (new NovinkyController())->update($uid);
});
$router->add('DELETE', '/api/novinky/{uid}', function (string $uid) {
    AuthController::requireAuth();
    (new NovinkyController())->destroy($uid);
});

// Zvířata (Protected)
$router->add('POST', '/api/zvirata', function () {
    AuthController::requireAuth();
    (new ZvirataController())->store();
});
$router->add('PUT', '/api/zvirata/{uid}', function (string $uid) {
    AuthController::requireAuth();
    (new ZvirataController())->update($uid);
});
$router->add('DELETE', '/api/zvirata/{uid}', function (string $uid) {
    AuthController::requireAuth();
    (new ZvirataController())->destroy($uid);
});

// Attachments (Protected upload)
$router->add('POST', '/api/attachments', function () {
    AuthController::requireAuth();
    (new AttachmentController())->upload();
});

// Users / Credentials (Protected)
$router->add('GET', '/api/users', function () {
    AuthController::requireAuth();
    (new CredentialsController())->index();
});
$router->add('POST', '/api/users', function () {
    AuthController::requireAuth();
    (new CredentialsController())->store();
});
$router->add('PUT', '/api/users/{user}', function (string $user) {
    AuthController::requireAuth();
    (new CredentialsController())->update($user);
});
$router->add('DELETE', '/api/users/{user}', function (string $user) {
    AuthController::requireAuth();
    (new CredentialsController())->destroy($user);
});

// Dispatch request
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';

$router->dispatch($method, $uri);
