<?php
namespace App\Core;
use PDO;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(array $c): PDO
    {
        return self::$pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    public static function pdo(): PDO
    {
        return self::$pdo ?? self::connect((require ROOT . '/config.php')['db']);
    }
    public static function run(string $sql, array $params = []): \PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st;
    }
    public static function all(string $sql, array $p = []): array { return self::run($sql, $p)->fetchAll(); }
    public static function one(string $sql, array $p = []): ?array { return self::run($sql, $p)->fetch() ?: null; }
    public static function value(string $sql, array $p = []): mixed { return self::run($sql, $p)->fetchColumn(); }
}
