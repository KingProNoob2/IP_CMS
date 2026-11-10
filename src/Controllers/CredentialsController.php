<?php

namespace App\Controllers;

use App\Repositories\CredentialsRepository;

/**
 * CredentialsController
 * 
 * Manages user accounts (list, create, change password, delete).
 */
class CredentialsController {
    private CredentialsRepository $repo;

    public function __construct(?CredentialsRepository $repo = null) {
        $this->repo = $repo ?? new CredentialsRepository();
    }

    /**
     * GET /api/users or /api/users?user=xyz
     */
    public function index(): void {
        $username = $_GET['user'] ?? null;
        if ($username !== null) {
            $exists = $this->repo->findByUsername($username) !== null;
            if (!$exists) {
                $this->sendJson(404, ['error' => 'not_found', 'message' => "User '{$username}' not found."]);
            }
            $this->sendJson(200, ['user' => $username, 'exists' => true]);
        }

        $allUsers = $this->repo->findAll();
        // Return only the usernames, never reveal hashes
        $this->sendJson(200, ['users' => array_keys($allUsers)]);
    }

    /**
     * POST /api/users
     * Creates a new user with a hashed password.
     */
    public function store(): void {
        $body = $this->readJsonBody();

        $username = trim($body['username'] ?? '');
        $password = trim($body['password'] ?? '');

        if ($username === '' || $password === '') {
            $this->sendJson(400, ['error' => 'bad_request', 'message' => 'Both username and password are required.']);
        }

        if ($this->repo->findByUsername($username) !== null) {
            $this->sendJson(409, ['error' => 'conflict', 'message' => "User '{$username}' already exists."]);
        }

        $this->repo->setCredential($username, $password);
        $this->sendJson(201, ['message' => 'User created successfully', 'user' => $username]);
    }

    /**
     * PUT /api/users/{user}
     * Updates an existing user's password.
     */
    public function update(string $username): void {
        $body = $this->readJsonBody();

        $newPassword = trim($body['password'] ?? '');
        if ($newPassword === '') {
            $this->sendJson(400, ['error' => 'bad_request', 'message' => 'New password is required.']);
        }

        if ($this->repo->findByUsername($username) === null) {
            $this->sendJson(404, ['error' => 'not_found', 'message' => "User '{$username}' not found."]);
        }

        $this->repo->setCredential($username, $newPassword);
        $this->sendJson(200, ['message' => 'Password updated successfully', 'user' => $username]);
    }

    /**
     * DELETE /api/users/{user}
     * Deletes a user account.
     */
    public function destroy(string $username): void {
        if (!$this->repo->delete($username)) {
            $this->sendJson(404, ['error' => 'not_found', 'message' => "User '{$username}' not found."]);
        }
        $this->sendJson(200, ['message' => 'User deleted successfully', 'user' => $username]);
    }

    /**
     * Reads JSON request body.
     * 
     * @return array<string, mixed>
     */
    private function readJsonBody(): array {
        $raw = file_get_contents('php://input');
        if (trim($raw) === '') {
            $this->sendJson(400, ['error' => 'bad_request', 'message' => 'Request body is empty, JSON expected.']);
        }

        $data = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->sendJson(400, ['error' => 'bad_request', 'message' => 'Malformed JSON: ' . json_last_error_msg()]);
        }

        return $data;
    }

    /**
     * Sends a JSON response and exits.
     * 
     * @param int $status
     * @param array<string, mixed> $data
     * @return void
     */
    private function sendJson(int $status, array $data): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
