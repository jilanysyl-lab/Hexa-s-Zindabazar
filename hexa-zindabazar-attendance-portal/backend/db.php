<?php
// PDO Database connection helper

declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class Database {
    private static ?PDO $connection = null;

    public static function connection(): PDO {
        if (self::$connection === null) {
            $host = env('DB_HOST', '127.0.0.1');
            $port = (int) env('DB_PORT', '3306');
            $db   = env('DB_NAME', 'hexa_portal');
            $user = env('DB_USER', 'root');
            $pass = env('DB_PASS', '');
            $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            self::$connection = new PDO($dsn, $user, $pass, $options);
        }
        return self::$connection;
    }
}
