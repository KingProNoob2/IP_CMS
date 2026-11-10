<?php

namespace App\Repositories;

class TokenRepository {
    private string $filePath;

    /**
     * @param string|null $filePath
     */
    public function __construct(?string $filePath = null) {
        $this->filePath = $filePath ?? dirname(__DIR__, 2) . '/data/tokens.json';
    }

    /**
     * Read all tokens from data/tokens.json
     * @return array<string, array{username: string, created_at: string}>
     */
    public function findAll(): array {
        if (!file_exists($this->filePath)) {
            return [];
        }
        $content = file_get_contents($this->filePath);
        return json_decode($content, true) ?? [];
    }

    /**
     * Save a new token for a logged-in user
     * @param string $token
     * @param string $username
     * @return void
     */
    public function saveToken(string $token, string $username): void {
        $tokens = $this->findAll();
        $tokens[$token] = [
            'username'   => $username,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ];
        file_put_contents($this->filePath, json_encode($tokens, JSON_PRETTY_PRINT));
    }

    /**
     * Check if a token exists and return the associated user
     * @param string $token
     * @return string|null Username if valid, null if invalid
     */
    public function findUserByToken(string $token): ?string {
        $tokens = $this->findAll();
        return $tokens[$token]['username'] ?? null;
    }

    /**
     * Invalidate (logout) a token
     * @param string $token
     * @return void
     */
    public function removeToken(string $token): void {
        $tokens = $this->findAll();
        if (isset($tokens[$token])) {
            unset($tokens[$token]);
            file_put_contents($this->filePath, json_encode($tokens, JSON_PRETTY_PRINT));
        }
    }
}
