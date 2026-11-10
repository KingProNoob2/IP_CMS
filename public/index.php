<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../src/Autoloader.php';

use App\Config;
use App\Controllers\AttachmentController;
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
$novinky = new NovinkyController();
$zvirata = new ZvirataController();
$credentials = new CredentialsController();
$attachments = new AttachmentController();

// --- Novinky Routes (MySQL) ---
// TODO: apply auth middleware to POST/PUT/DELETE
$router->add('GET',    '/api/novinky',       [$novinky, 'index']);
$router->add('GET',    '/api/novinky/{uid}', [$novinky, 'show']);
$router->add('POST',   '/api/novinky',       [$novinky, 'store']);
$router->add('PUT',    '/api/novinky/{uid}', [$novinky, 'update']);
$router->add('DELETE', '/api/novinky/{uid}', [$novinky, 'destroy']);

// --- Zvířata Routes (MySQL) ---
// TODO: apply auth middleware to POST/PUT/DELETE
$router->add('GET',    '/api/zvirata',       [$zvirata, 'index']);
$router->add('GET',    '/api/zvirata/{uid}', [$zvirata, 'show']);
$router->add('POST',   '/api/zvirata',       [$zvirata, 'store']);
$router->add('PUT',    '/api/zvirata/{uid}', [$zvirata, 'update']);
$router->add('DELETE', '/api/zvirata/{uid}', [$zvirata, 'destroy']);

// --- Credentials / Users Routes (JSON Auth store in data/) ---
$router->add('GET',    '/api/users',        [$credentials, 'index']);
$router->add('POST',   '/api/users',        [$credentials, 'store']);
$router->add('PUT',    '/api/users/{user}', [$credentials, 'update']);
$router->add('DELETE', '/api/users/{user}', [$credentials, 'destroy']);

// --- Attachments Routes (Stored in data/attachments/) ---
$router->add('POST',   '/api/attachments',            [$attachments, 'upload']);
$router->add('GET',    '/api/attachments/{filename}', [$attachments, 'serve']);

// Dispatch request
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';

$router->dispatch($method, $uri);
