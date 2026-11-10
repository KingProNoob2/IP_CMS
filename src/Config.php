<?php

namespace App;

/**
 * Config
 * 
 * Reads settings from your ".env" file (like DB_HOST, DB_USER, DB_PASS).
 * Also checks OS environment variables via getenv().
 * 
 * Usage:
 * $host = Config::get('DB_HOST', '127.0.0.1');
 */
class Config {
    /**
     * Cache for loaded environment settings so we only read the file once.
     * @var array<string, string>
     */
    private static array $settings = [];
    private static bool $isLoaded = false;

    /**
     * Reads the .env file line by line and stores KEY=VALUE pairs.
     * 
     * @param string|null $envFilePath Optional custom path to .env
     * @return void
     */
    public static function load(?string $envFilePath = null): void {
        // Only parse the file once per request
        if (self::$isLoaded) {
            return;
        }

        $filePath = $envFilePath ?? dirname(__DIR__) . '/.env';

        if (file_exists($filePath)) {
            $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            if ($lines !== false) {
                foreach ($lines as $line) {
                    $line = trim($line);

                    // Ignore empty lines and comments starting with "#"
                    if ($line === '' || str_starts_with($line, '#')) {
                        continue;
                    }

                    // Split line on the first "=" sign
                    if (str_contains($line, '=')) {
                        [$key, $value] = explode('=', $line, 2);
                        $key = trim($key);
                        $value = trim($value);

                        // Remove quotes if present: "secret" -> secret
                        $value = trim($value, '"\'');

                        self::$settings[$key] = $value;
                    }
                }
            }
        }

        self::$isLoaded = true;
    }

    /**
     * Get a setting by key, or return a default value if not set.
     * 
     * @param string $key Name of the setting, e.g. "DB_NAME"
     * @param mixed $default Fallback value if setting does not exist
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed {
        self::load();

        if (array_key_exists($key, self::$settings)) {
            return self::$settings[$key];
        }

        $envValue = getenv($key);
        if ($envValue !== false) {
            return $envValue;
        }

        return $default;
    }
}
