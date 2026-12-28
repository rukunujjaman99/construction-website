<?php
declare(strict_types=1);
// php -S support: let real static files through
if (PHP_SAPI === 'cli-server') {
    $f = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (($f === '/install.php' || preg_match('#^/(assets|uploads)/#', $f)) && is_file(__DIR__ . $f)) return false;
}
require __DIR__ . '/app/bootstrap.php';
if (!is_file(__DIR__ . '/config.php')) { header('Location: ' . url('install.php')); exit; }
(new App\Controllers\Kernel())->run();
