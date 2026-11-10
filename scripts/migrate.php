<?php

require_once __DIR__ . '/../src/Autoloader.php';

use App\Config;

Config::load();

$host = Config::get('DB_HOST', '127.0.0.1');
$port = Config::get('DB_PORT', '3306');
$dbName = Config::get('DB_NAME', 'app_db');
$user = Config::get('DB_USER', 'root');
$pass = Config::get('DB_PASS', '');

echo "=== Running Database Migration ===\n";
echo "Host: {$host}:{$port}\n";
echo "Database: {$dbName}\n";

try {
    // 1. Connect without dbname to ensure database exists
    $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    echo "Creating database if not exists `{$dbName}`...\n";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // 2. Connect with dbname
    $pdo->exec("USE `{$dbName}`");

    $schemaFile = __DIR__ . '/../database/schema.sql';
    if (!file_exists($schemaFile)) {
        throw new RuntimeException("Schema file not found at {$schemaFile}");
    }

    $sql = file_get_contents($schemaFile);
    echo "Executing schema.sql...\n";
    $pdo->exec($sql);

    echo "Migration completed successfully!\n";

    // Verify tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Existing tables in `{$dbName}`:\n";
    foreach ($tables as $t) {
        echo " - {$t}\n";
    }
} catch (PDOException $e) {
    fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
    exit(1);
} catch (Throwable $e) {
    fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
    exit(1);
}
