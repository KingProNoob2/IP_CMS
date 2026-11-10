<?php

namespace App;

class Config {
    /**
     * @var array<string, string>
     */
    private static array $vars = [];
    private static bool $loaded = false;

    /**
     * @param string|null $path
     * @return void
     */
    public static function load(?string $path = null): void {
        if (self::$loaded) {
            return;
        }

        $path = $path ?? dirname(__DIR__) . '/.env';
        if (file_exists($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                if (strpos($line, '=') !== false) {
                    [$key, $value] = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    // Strip optional quotes
                    if (preg_match('/^(["\'])(.*)\1$/', $value, $matches)) {
                        $value = $matches[2];
                    }
                    self::$vars[$key] = $value;
                    if (getenv($key) === false) {
                        putenv("{$key}={$value}");
                    }
                    $_ENV[$key] = $value;
                }
            }
        }

        self::$loaded = true;
    }

    /**
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed {
        self::load();
        return self::$vars[$key] ?? getenv($key) ?: $default;
    }
}
