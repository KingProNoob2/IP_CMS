<?php

namespace App\Controllers;

use App\Repositories\CredentialsRepository;
use App\Repositories\TokenRepository;

class AuthController {
    private CredentialsRepository $credentialsRepo;
    private TokenRepository $tokenRepo;

    /**
     * @param CredentialsRepository|null $credentialsRepo
     * @param TokenRepository|null $tokenRepo
     */
    public function __construct(
        ?CredentialsRepository $credentialsRepo = null,
        ?TokenRepository $tokenRepo = null
    ) {
        $this->credentialsRepo = $credentialsRepo ?? new CredentialsRepository();
        $this->tokenRepo = $tokenRepo ?? new TokenRepository();
    }

    /**
     * POST /api/auth/login
     * Checks username and password, generates a Bearer token if valid.
     * @return void
     */
    public function login(): void {
        $body = $this->getJsonBody();

        $username = $body['username'] ?? '';
        $password = $body['password'] ?? '';

        if ($username === '' || $password === '') {
            $this->jsonResponse(400, [
                'error'   => 'bad_request',
                'message' => 'Please provide both username and password.'
            ]);
        }

        // 1. Look up user hash in data/credentials.json
        $hashedPassword = $this->credentialsRepo->findByUsername($username);

        // 2. Verify password
        if (!$hashedPassword || !password_verify($password, $hashedPassword)) {
            $this->jsonResponse(401, [
                'error'   => 'unauthorized',
                'message' => 'Invalid username or password.'
            ]);
        }

        // 3. Generate a secure random Bearer token (64 characters hex)
        $token = bin2hex(random_bytes(32));

        // 4. Save token to data/tokens.json
        $this->tokenRepo->saveToken($token, $username);

        // 5. Return token to client
        $this->jsonResponse(200, [
            'message' => 'Login successful',
            'token'   => $token,
            'user'    => $username,
        ]);
    }

    /**
     * POST /api/auth/logout
     * Invalidates the sent Bearer token.
     * @return void
     */
    public function logout(): void {
        $token = self::getBearerToken();
        if ($token) {
            $this->tokenRepo->removeToken($token);
        }

        $this->jsonResponse(200, [
            'message' => 'Logged out successfully.'
        ]);
    }

    /**
     * Helper to read the Bearer token from HTTP headers.
     * Looks in $_SERVER['HTTP_AUTHORIZATION'] or getallheaders().
     * @return string|null
     */
    public static function getBearerToken(): ?string {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if ($header === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            $header = $headers['Authorization'] ?? ($headers['authorization'] ?? '');
        }

        // Expects: "Bearer <token>"
        if (preg_match('/Bearer\s+(\S+)/i', $header, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Middleware check: call this before protected actions.
     * If the token is missing or invalid, halts execution with 401 Unauthorized.
     * @return string Logged-in username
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
     * @param array<string, mixed> $data
     * @return void
     */
    private function jsonResponse(int $status, array $data): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
