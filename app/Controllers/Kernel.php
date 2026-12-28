<?php
namespace App\Controllers;

final class Kernel
{
    public function run(): void
    {
        try {
            $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
            if (base_path() !== '' && stripos($path, base_path()) === 0) $path = substr($path, strlen(base_path()));
            $parts = array_values(array_filter(explode('/', $path), 'strlen'));
            if (($parts[0] ?? '') === 'index.php') array_shift($parts);
            \App\Upgrade::run();
            if (($parts[0] ?? '') === 'admin') { (new Admin())->handle(array_slice($parts, 1)); return; }
            (new Site())->handle($parts);
        } catch (\Throwable $e) {
            error_log((string)$e);
            http_response_code(500);
            echo '<!doctype html><meta charset="utf-8"><title>Server error</title><p>Something went wrong. Please try again. Details are in the server error log.</p>';
        }
    }
}
