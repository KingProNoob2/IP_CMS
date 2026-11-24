<?php

namespace App;

use PDO;
use PDOException;

/**
 * Database
 * 
 * Manages the connection to the MySQL database.
 * Reuses one single connection throughout the request (Singleton pattern).
 * 
 * Usage:
 * $db = Database::getConnection();
 * $stmt = $db->query("SELECT * FROM novinky");
 */
class Database {
    /**
     * Stored single connection object.
     */
    private static ?PDO $connection = null;

    /**
     * Connects to MySQL using PDO and returns the connection.
     * 
     * @return PDO
     */
    public static function getConnection(): PDO {
        // If we already connected earlier during this request, reuse that connection
        if (self::$connection !== null) {
            return self::$connection;
        }

        // 1. Read database credentials from .env
        $host = Config::get('DB_HOST', '127.0.0.1');
        $port = Config::get('DB_PORT', '3306');
        $name = Config::get('DB_NAME', 'app_db');
        $user = Config::get('DB_USER', 'root');
        $pass = Config::get('DB_PASS', '');

        // 2. Data Source Name (DSN) - charset utf8mb4 supports Czech characters
        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

        // 3. Connect to MySQL with safe default options
        try {
            self::$connection = new PDO($dsn, $user, $pass, [
                // Throw exceptions whenever a query fails so errors aren't hidden
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

                // Return rows as associative arrays: $row['title']
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

                // Use real prepared statements in MySQL for maximum security
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new PDOException("Database connection failed: " . $e->getMessage());
        }

        return self::$connection;
    }

    /**
     * Closes the connection (useful when running migration scripts or tests).
     * 
     * @return void
     */
    public static function reset(): void {
        self::$connection = null;
    }
}
