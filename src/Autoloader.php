<?php

/**
 * Autoloader
 * 
 * Why this exists:
 * Instead of writing require_once '...' at the top of every file,
 * PHP calls this function whenever you try to use a class from the App namespace.
 * 
 * Example:
 * new App\Controllers\NovinkyController()
 * -> automatically loads: src/Controllers/NovinkyController.php
 */

spl_autoload_register(function (string $className): void {
    // Only load classes that start with "App\"
    $prefix = 'App\\';
    if (!str_starts_with($className, $prefix)) {
        return;
    }

    // Strip "App\" from the start: "App\Controllers\Novinky" becomes "Controllers\Novinky"
    $relativeClass = substr($className, strlen($prefix));

    // Turn backslashes into slashes for folder paths: "Controllers/Novinky.php"
    $filePath = __DIR__ . '/' . str_replace('\\', '/', $relativeClass) . '.php';

    // If the file exists on disk, load it once
    if (file_exists($filePath)) {
        require_once $filePath;
    }
});
