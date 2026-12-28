<?php
namespace App\Core;

/** Small table gateway. Table and column names come from code only, never from user input. */
final class Model
{
    public function __construct(public readonly string $table) {}
    public static function of(string $table): self { return new self($table); }

    public function all(string $order = 'id', string $where = '1', array $p = []): array
    {
        return Database::all("SELECT * FROM `{$this->table}` WHERE $where ORDER BY $order", $p);
    }
    public function find(int $id): ?array { return Database::one("SELECT * FROM `{$this->table}` WHERE id=?", [$id]); }
    public function first(string $where, array $p): ?array { return Database::one("SELECT * FROM `{$this->table}` WHERE $where LIMIT 1", $p); }
    public function count(string $where = '1', array $p = []): int { return (int)Database::value("SELECT COUNT(*) FROM `{$this->table}` WHERE $where", $p); }
    public function insert(array $d): int
    {
        $cols = array_keys($d);
        Database::run("INSERT INTO `{$this->table}` (`" . implode('`,`', $cols) . "`) VALUES (" . rtrim(str_repeat('?,', count($cols)), ',') . ")", array_values($d));
        return (int)Database::pdo()->lastInsertId();
    }
    public function update(int $id, array $d): void
    {
        if (!$d) return;
        $set = implode(',', array_map(fn($c) => "`$c`=?", array_keys($d)));
        Database::run("UPDATE `{$this->table}` SET $set WHERE id=?", [...array_values($d), $id]);
    }
    public function delete(int $id): void { Database::run("DELETE FROM `{$this->table}` WHERE id=?", [$id]); }
}
