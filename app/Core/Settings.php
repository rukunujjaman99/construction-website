<?php
namespace App\Core;

final class Settings
{
    private static ?array $cache = null;
    public static function all(): array
    {
        return self::$cache ??= array_column(Database::all('SELECT name,value FROM settings'), 'value', 'name');
    }
    public static function get(string $k, string $default = ''): string { return (string)(self::all()[$k] ?? $default); }
    public static function set(string $k, string $v): void
    {
        Database::run('INSERT INTO settings(name,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)', [$k, $v]);
        self::$cache = null;
    }
}
