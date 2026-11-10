<?php

namespace App\Repositories;

class CredentialsRepository {
    private string $filePath;

    /**
     * @param string|null $filePath
     */
    public function __construct(?string $filePath = null) {
        $this->filePath = $filePath ?? dirname(__DIR__, 2) . '/data/credentials.json';
    }

    /**
     * @return array<string, string>
     */
    public function findAll(): array {
        if (!file_exists($this->filePath)) {
            return [];
        }
        $content = file_get_contents($this->filePath);
        return json_decode($content, true) ?? [];
    }

    /**
     * @param string $username
     * @return string|null
     */
    public function findByUsername(string $username): ?string {
        $data = $this->findAll();
        return $data[$username] ?? null;
    }

    /**
     * @param array<string, string> $credentials
     * @return void
     */
    public function saveAll(array $credentials): void {
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($this->filePath, json_encode($credentials, JSON_PRETTY_PRINT));
    }

    /**
     * @param string $username
     * @param string $password
     * @return void
     */
    public function setCredential(string $username, string $password): void {
        $data = $this->findAll();
        $data[$username] = password_hash($password, PASSWORD_DEFAULT);
        $this->saveAll($data);
    }

    /**
     * @param string $username
     * @return bool
     */
    public function delete(string $username): bool {
        $data = $this->findAll();
        if (!isset($data[$username])) {
            return false;
        }
        unset($data[$username]);
        $this->saveAll($data);
        return true;
    }
}
