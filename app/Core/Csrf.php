<?php
namespace App\Core;

final class Csrf
{
    public static function token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
    public static function field(): string { return '<input type="hidden" name="_token" value="' . self::token() . '">'; }
    public static function valid(): bool { return is_string($_POST['_token'] ?? null) && hash_equals(self::token(), $_POST['_token']); }
}
