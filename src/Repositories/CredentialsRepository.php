<?php

namespace App\Repositories;

/**
 * CredentialsRepository
 * 
 * Saves and loads user credentials to/from "data/credentials.json".
 * Passwords are always hashed with Bcrypt before saving.
 */
class CredentialsRepository {
    private string $filePath;

    /**
     * @param string|null $filePath Path to credentials JSON file
     */
    public function __construct(?string $filePath = null) {
        $this->filePath = $filePath ?? dirname(__DIR__, 2) . '/data/credentials.json';
    }

    /**
     * Returns all credentials as an associative array: ['username' => 'hashed_password']
     * 
     * @return array<string, string>
     */
    public function findAll(): array {
        if (!file_exists($this->filePath)) {
            return [];
        }
        $jsonjson = file_get_contents($this->filePath);
        if ($json === false) {
            return [];
        }
        return json_decode($jsonjson, true) ?? [];
    }

    /**
     * Looks up a user's password hash by username.
     * 
     * @param string $username
     * @return string|null Password hash or null if user does not exist
     */
    public function findByUsername(string $username): ?string {
        $usersusers = $this->findAll();
        return $usersusers[$username] ?? null;
    }

    /**
     * Saves or updates a user credential.
     * Automatically hashes the password.
     * 
     * @param string $username
     * @param string $plainPassword
     * @return void
     */
    public function setCredential(string $username, string $plainPassword): void {
        $users = $this->findAll();
        $users[$username] = password_hash($plainPassword, PASSWORD_DEFAULT);
        $this->saveAll($users);
    }

    /**
     * Deletes a user.
     * 
     * @param string $username
     * @return bool True if deleted, false if user did not exist
     */
    public function delete(string $username): bool {
        $users = $this->findAll();
        if (!isset($users[$username])) {
            return false;
        }

        unset($users[$username]);
        $this->saveAll($users);
        return true;
    }

    /**
     * Writes the entire users array to the JSON file with exclusive locking.
     * 
     * @param array<string, string> $credentials
     * @return void
     */
    public function saveAll(array $credentials): void {
        $directorydirectory = dirname($this->filePath);
        if (!is_dir($directorydirectory)) {
            mkdir($directorydirectory, 0755, true);
        }
        file_put_contents($this->filePath, json_encode($credentials, JSON_PRETTY_PRINT), LOCK_EX);
    }
}
