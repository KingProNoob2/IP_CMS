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
$auth = new AuthController();
$novinky = new NovinkyController();
$zvirata = new ZvirataController();
$credentials = new CredentialsController();
$attachments = new AttachmentController();

// ==========================================
// 1. Authentication Routes (Public)
// ==========================================
$router->add('POST', '/api/auth/login',  [$auth, 'login']);
$router->add('POST', '/api/auth/logout', [$auth, 'logout']);

// ==========================================
// 2. Public Read Endpoints (GET is open)
// ==========================================
$router->add('GET', '/api/novinky',             [$novinky, 'index']);
$router->add('GET', '/api/novinky/{uid}',        [$novinky, 'show']);

$router->add('GET', '/api/zvirata',             [$zvirata, 'index']);
$router->add('GET', '/api/zvirata/{uid}',       [$zvirata, 'show']);

$router->add('GET', '/api/attachments/{filename}', [$attachments, 'serve']);

// ==========================================
// 3. Protected Write Endpoints (Require Bearer Token)
// ==========================================

// Novinky (Protected)
$router->add('POST', '/api/novinky', function() use ($novinky) {
    AuthController::requireAuth();
    $novinky->store();
});
$router->add('PUT', '/api/novinky/{uid}', function(string $uid) use ($novinky) {
    AuthController::requireAuth();
    $novinky->update($uid);
});
$router->add('DELETE', '/api/novinky/{uid}', function(string $uid) use ($novinky) {
    AuthController::requireAuth();
    $novinky->destroy($uid);
});

// Zvířata (Protected)
$router->add('POST', '/api/zvirata', function() use ($zvirata) {
    AuthController::requireAuth();
    $zvirata->store();
});
$router->add('PUT', '/api/zvirata/{uid}', function(string $uid) use ($zvirata) {
    AuthController::requireAuth();
    $zvirata->update($uid);
});
$router->add('DELETE', '/api/zvirata/{uid}', function(string $uid) use ($zvirata) {
    AuthController::requireAuth();
    $zvirata->destroy($uid);
});

// Attachments (Protected upload)
$router->add('POST', '/api/attachments', function() use ($attachments) {
    AuthController::requireAuth();
    $attachments->upload();
});

// Users / Credentials (Protected)
$router->add('GET', '/api/users', function() use ($credentials) {
    AuthController::requireAuth();
    $credentials->index();
});
$router->add('POST', '/api/users', function() use ($credentials) {
    AuthController::requireAuth();
    $credentials->store();
});
$router->add('PUT', '/api/users/{user}', function(string $user) use ($credentials) {
    AuthController::requireAuth();
    $credentials->update($user);
});
$router->add('DELETE', '/api/users/{user}', function(string $user) use ($credentials) {
    AuthController::requireAuth();
    $credentials->destroy($user);
});

// --- Attachments Routes (Stored in data/attachments/) ---
$router->add('POST',   '/api/attachments',            [$attachments, 'upload']);
$router->add('GET',    '/api/attachments/{filename}', [$attachments, 'serve']);

// Dispatch request
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';

$router->dispatch($method, $uri);
