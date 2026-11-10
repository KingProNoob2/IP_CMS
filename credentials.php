<?php

// Store credentials.json outside of Sources (in project root)
$file = dirname(__DIR__) . '/credentials.json';

// 1. CREATE / SAVE: Converts PHP array to JSON and writes to file
function saveCredentials(string $file, array $credentials): void {
    file_put_contents($file, json_encode($credentials, JSON_PRETTY_PRINT));
}

// 2. PARSE / READ: Reads file and decodes JSON into an associative array
function loadCredentials(string $file): array {
    if (!file_exists($file)) {
        return [];
    }
    $json = file_get_contents($file);
    return json_decode($json, true) ?? [];
}

// 3. MODIFY: Updates an existing username or adds a new one
function setCredential(string $file, string $username, string $password): void {
    $credentials = loadCredentials($file);
    $credentials[$username] = $password;
    saveCredentials($file, $credentials);
}
