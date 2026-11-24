<?php

namespace App\Controllers;

use App\Repositories\CredentialsRepository;
use App\Repositories\TokenRepository;

/**
 * AuthController
 * 
 * Handles user login, logout, and token authorization check.
 */
class AuthController {
    private CredentialsRepository $credentialsRepo;
    private TokenRepository $tokenRepo;

    public function __construct(
        ?CredentialsRepository $credentialsRepo = null,
        ?TokenRepository $tokenRepo = null
    ) {
        $this->credentialsRepo = $credentialsRepo ?? new CredentialsRepository();
        $this->tokenRepo = $tokenRepo ?? new TokenRepository();
    }

    /**
     * POST /api/auth/login
     * Verifies username/password and issues a 64-char Bearer token.
     */
    public function login(): void {
        $body = $this->readJsonBody();

        $username = isset($body['username']) && is_string($body['username']) ? trim($body['username']) : '';
        // Do not trim passwords: leading/trailing spaces can be part of a user's password
        $password = isset($body['password']) && is_string($body['password']) ? $body['password'] : '';

        if ($username === '' || $password === '') {
            $this->sendJson(400, [
                'error'   => 'bad_request',
                'message' => 'Please provide both username and password.'
            ]);
        }

        // 1. Look up user hash in data/credentials.json
        $hash = $this->credentialsRepo->findByUsername($username);

        // 2. Verify password with password_verify()
        if (!$hash || !password_verify($password, $hash)) {
            $this->sendJson(401, [
                'error'   => 'unauthorized',
                'message' => 'Invalid username or password.'
            ]);
        }

        // 3. Generate a safe random token (64 hex characters)
        $token = bin2hex(random_bytes(32));

        // 4. Save token to data/tokens.json
        $this->tokenRepo->saveToken($token, $username);

        // 5. Return token to the client
        $this->sendJson(200, [
            'message' => 'Login successful',
            'token'   => $token,
            'user'    => $username,
        ]);
    }

    /**
     * POST /api/auth/logout
     * Deletes the active Bearer token.
     */
    public function logout(): void {
        $token = self::getBearerToken();
        if ($token) {
            $this->tokenRepo->removeToken($token);
        }

        $this->sendJson(200, [
            'message' => 'Logged out successfully.'
        ]);
    }

    /**
     * Reads the Bearer token from the "Authorization" HTTP header.
     * 
     * @return string|null The token string or null if not provided
     */
    public static function getBearerToken(): ?string {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if ($header === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            $header = $headers['Authorization'] ?? ($headers['authorization'] ?? '');
        }

        // Header format: "Bearer <token>"
        if (preg_match('/Bearer\s+(\S+)/i', $header, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Middleware helper: Call this before protected routes.
     * If the token is missing or expired, halts with 401 Unauthorized.
     * 
     * @return string The logged-in username
     */
    public static function requireAuth(): string {
        $token = self::getBearerToken();

        if (!$token) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error'   => 'unauthorized',
                'message' => 'Missing Authorization header. Please pass "Authorization: Bearer <token>".'
            ], JSON_PRETTY_PRINT);
            exit;
        }

        $tokenRepo = new TokenRepository();
        $username = $tokenRepo->findUserByToken($token);

        if (!$username) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error'   => 'unauthorized',
                'message' => 'Invalid or expired token. Please log in again.'
            ], JSON_PRETTY_PRINT);
            exit;
        }

        return $username;
    }

    /**
     * Reads JSON request body.
     * 
     * @return array<string, mixed>
     */
    private function readJsonBody(): array {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            $this->sendJson(400, ['error' => 'bad_request', 'message' => 'Request body is empty, JSON expected.']);
        }

        $data = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->sendJson(400, ['error' => 'bad_request', 'message' => 'Malformed JSON: ' . json_last_error_msg()]);
        }

        if (!is_array($data)) {
            $this->sendJson(400, ['error' => 'bad_request', 'message' => 'JSON body must be an object.']);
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
