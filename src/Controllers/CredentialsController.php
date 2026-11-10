<?php

namespace App\Controllers;

use App\Repositories\CredentialsRepository;

class CredentialsController {
    private CredentialsRepository $repo;

    /**
     * @param CredentialsRepository|null $repo
     */
    public function __construct(?CredentialsRepository $repo = null) {
        $this->repo = $repo ?? new CredentialsRepository();
    }

    /**
     * GET /api/users or /api/users?user=xyz
     * @return void
     */
    public function index(): void {
        $username = $_GET['user'] ?? null;
        if ($username !== null) {
            $exists = $this->repo->findByUsername($username) !== null;
            if (!$exists) {
                $this->jsonResponse(404, ['error' => 'not_found', 'message' => 'User not found']);
            }
            $this->jsonResponse(200, ['user' => $username, 'exists' => true]);
        }

        $all = $this->repo->findAll();
        $this->jsonResponse(200, ['users' => array_keys($all)]);
    }

    /**
     * POST /api/users
     * @return void
     */
    public function store(): void {
        $body = $this->getJsonBody();

        if (empty($body['username']) || empty($body['password'])) {
            $this->jsonResponse(400, ['error' => 'bad_request', 'message' => 'Both username and password are required']);
        }

        if ($this->repo->findByUsername($body['username']) !== null) {
            $this->jsonResponse(409, ['error' => 'conflict', 'message' => 'User already exists']);
        }

        $this->repo->setCredential($body['username'], $body['password']);
        $this->jsonResponse(201, ['message' => 'User created', 'user' => $body['username']]);
    }

    /**
     * PUT /api/users/{user}
     * @param string $username
     * @return void
     */
    public function update(string $username): void {
        $body = $this->getJsonBody();

        if (empty($body['password'])) {
            $this->jsonResponse(400, ['error' => 'bad_request', 'message' => 'Password is required in request body']);
        }

        if ($this->repo->findByUsername($username) === null) {
            $this->jsonResponse(404, ['error' => 'not_found', 'message' => 'User not found']);
        }

        $this->repo->setCredential($username, $body['password']);
        $this->jsonResponse(200, ['message' => 'Password updated', 'user' => $username]);
    }

    /**
     * DELETE /api/users/{user}
     * @param string $username
     * @return void
     */
    public function destroy(string $username): void {
        if (!$this->repo->delete($username)) {
            $this->jsonResponse(404, ['error' => 'not_found', 'message' => 'User not found']);
        }
        $this->jsonResponse(200, ['message' => 'User deleted', 'user' => $username]);
    }

    /**
     * @return array<string, mixed>
     */
    private function getJsonBody(): array {
        $raw = file_get_contents('php://input');
        if (trim($raw) === '') {
            $this->jsonResponse(400, ['error' => 'bad_request', 'message' => 'Request body is empty, JSON expected.']);
        }

        $data = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->jsonResponse(400, ['error' => 'bad_request', 'message' => 'Malformed JSON: ' . json_last_error_msg()]);
        }

        return $data;
    }

    /**
     * @param int $status
     * @param mixed $data
     * @return void
     */
    private function jsonResponse(int $status, mixed $data): void {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
