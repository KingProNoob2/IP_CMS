<?php

namespace App;

use PDO;
use PDOException;

class Database {
    private static ?PDO $instance = null;

    /**
     * Get the PDO connection singleton, configured strictly for MySQL.
     * @return PDO
     */
    public static function getConnection(): PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        Config::load();

        $host = Config::get('DB_HOST', '127.0.0.1');
        $port = Config::get('DB_PORT', '3306');
        $dbName = Config::get('DB_NAME', 'app_db');
        $user = Config::get('DB_USER', 'root');
        $pass = Config::get('DB_PASS', '');

        $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";

        try {
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // Throw so upper error handler can handle 500 without leaking credentials
            throw new PDOException("Database connection failed: " . $e->getMessage(), (int)$e->getCode());
        }

        return self::$instance;
    }

    /**
     * Reset connection (helpful for migrations or tests).
     * @return void
     */
    public static function reset(): void {
        self::$instance = null;
    }
}
