<?php

namespace App\Repositories;

class CredentialsRepository {
    private string $filePath;

    public function __construct(?string $filePath = null) {
        $this->filePath = $filePath ?? dirname(__DIR__, 2) . '/credentials.json';
    }

    public function findAll(): array {
        if (!file_exists($this->filePath)) {
            return [];
        }
        $content = file_get_contents($this->filePath);
        return json_decode($content, true) ?? [];
    }

    public function findByUsername(string $username): ?string {
        $data = $this->findAll();
        return $data[$username] ?? null;
    }

    public function saveAll(array $credentials): void {
        file_put_contents($this->filePath, json_encode($credentials, JSON_PRETTY_PRINT));
    }

    public function setCredential(string $username, string $password): void {
        $data = $this->findAll();
        $data[$username] = password_hash($password, PASSWORD_DEFAULT);
        $this->saveAll($data);
    }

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
