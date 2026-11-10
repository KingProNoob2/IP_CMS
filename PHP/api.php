<?php
header('Content-Type: application/json; charset=UTF-8');

// Path to credentials.json in project root (outside PHP/)
$file = dirname(__DIR__) . '/credentials.json';

// Helper to send JSON responses with appropriate HTTP status code
function sendResponse(int $statusCode, array $data): void {
    http_response_code($statusCode);
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

// Helper to read current data
function getData(string $file): array {
    if (!file_exists($file)) {
        return [];
    }
    $content = file_get_contents($file);
    return json_decode($content, true) ?? [];
}

// Helper to save data
function saveData(string $file, array $data): void {
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

$method = $_SERVER['REQUEST_METHOD'];
$username = $_GET['user'] ?? null;
$data = getData($file);

switch ($method) {

    // GET: List all users or check a specific user
    case 'GET':
        if ($username) {
            if (!isset($data[$username])) {
                sendResponse(404, ['error' => 'User not found']);
            }
            sendResponse(200, ['user' => $username, 'exists' => true]);
        }
        // Return list of usernames (never expose passwords)
        sendResponse(200, ['users' => array_keys($data)]);
        break;

    // POST: Create a new user
    case 'POST':
        $body = json_decode(file_get_contents('php://input'), true);

        if (empty($body['username']) || empty($body['password'])) {
            sendResponse(400, ['error' => 'Both username and password are required']);
        }
        if (isset($data[$body['username']])) {
            sendResponse(409, ['error' => 'User already exists']);
        }

        $data[$body['username']] = password_hash($body['password'], PASSWORD_DEFAULT);
        saveData($file, $data);

        sendResponse(201, ['message' => 'User created', 'user' => $body['username']]);
        break;

    // PUT: Update an existing user's password
    case 'PUT':
        $body = json_decode(file_get_contents('php://input'), true);

        if (!$username || empty($body['password'])) {
            sendResponse(400, ['error' => 'Query parameter ?user=... and body { "password": "..." } are required']);
        }
        if (!isset($data[$username])) {
            sendResponse(404, ['error' => 'User not found']);
        }

        $data[$username] = password_hash($body['password'], PASSWORD_DEFAULT);
        saveData($file, $data);

        sendResponse(200, ['message' => 'Password updated', 'user' => $username]);
        break;

    // DELETE: Delete a user
    case 'DELETE':
        if (!$username) {
            sendResponse(400, ['error' => 'Query parameter ?user=... is required']);
        }
        if (!isset($data[$username])) {
            sendResponse(404, ['error' => 'User not found']);
        }

        unset($data[$username]);
        saveData($file, $data);

        sendResponse(200, ['message' => 'User deleted', 'user' => $username]);
        break;

    default:
        sendResponse(405, ['error' => 'Method Not Allowed']);
        break;
}
