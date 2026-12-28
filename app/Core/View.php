<?php
namespace App\Core;

final class View
{
    public static function make(string $name, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require ROOT . '/app/views/' . $name . '.php';
        return ob_get_clean();
    }
    public static function section(string $type, array $d): string
    {
        if (!preg_match('/^[a-z_]+$/', $type) || !is_file(ROOT . "/app/views/sections/$type.php")) return '';
        return self::make("sections/$type", ['d' => $d]);
    }
}
