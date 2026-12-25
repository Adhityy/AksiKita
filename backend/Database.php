<?php
declare(strict_types=1);

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $dbName = getenv('DB_NAME') ?: 'aksikita';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '';

        $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
        self::$pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => true,
        ]);

        return self::$pdo;
    }

    public static function logActivity(PDO $pdo, ?int $actorId, string $action, string $targetType, ?int $targetId, string $summary): void
    {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO activity_logs (actor_id, action, target_type, target_id, summary)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$actorId, $action, $targetType, $targetId, $summary]);
        } catch (Throwable $e) {
            // Non-blocking audit log
        }
    }
}
