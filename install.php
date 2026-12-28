<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
use App\Core\{Csrf, Database, Model};

if (is_file(ROOT . '/config.php')) { http_response_code(403); exit('Already installed. Delete install.php. (To reinstall, remove config.php first.)'); }
$error = '';
$https = !empty($_SERVER['HTTPS']) ? 'https' : 'http';
$in = $_POST + ['host' => 'localhost', 'name' => 'monoform', 'user' => 'root', 'pass' => '', 'app_url' => $https . '://' . preg_replace('/[^a-z0-9.\-:\[\]]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost') . base_path(), 'admin_name' => 'Administrator', 'admin_email' => '', 'admin_pass' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!Csrf::valid()) throw new RuntimeException('Session expired, submit again.');
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $in['name'])) throw new RuntimeException('Database name may use letters, numbers and _ only.');
        if (!filter_var($in['admin_email'], FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid admin email.');
        if (mb_strlen($in['admin_pass']) < 10) throw new RuntimeException('Admin password must be at least 10 characters.');
        if (!preg_match('#^https?://[^\s/]+#', $in['app_url'])) throw new RuntimeException('Website URL must start with http:// or https://');
        if (!is_writable(ROOT)) throw new RuntimeException('The website folder is not writable, so config.php cannot be saved.');
        $db = ['host' => $in['host'], 'name' => $in['name'], 'user' => $in['user'], 'pass' => $in['pass']];
        try { Database::connect($db); }
        catch (PDOException $e) {
            if ((int)$e->getCode() !== 1049) throw $e;
            $server = new PDO("mysql:host={$db['host']};charset=utf8mb4", $db['user'], $db['pass']);
            $server->exec("CREATE DATABASE `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            Database::connect($db);
        }
        foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(ROOT . '/app/schema.sql')))) as $sql) Database::pdo()->exec($sql);
        Database::pdo()->beginTransaction();
        if (!Model::of('roles')->count()) (new App\Seeder())->run();
        $super = (int)Database::value('SELECT id FROM roles WHERE is_super=1 LIMIT 1');
        Database::run('INSERT INTO users(name,email,password,role_id) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE password=VALUES(password), role_id=VALUES(role_id), active=1',
            [trim($in['admin_name']) ?: 'Administrator', trim($in['admin_email']), password_hash($in['admin_pass'], PASSWORD_DEFAULT), $super]);
        Database::pdo()->commit();
        App\Upgrade::run();
        $config = ['db' => $db, 'app_url' => rtrim($in['app_url'], '/')];
        if (file_put_contents(ROOT . '/config.php', "<?php\nreturn " . var_export($config, true) . ";\n", LOCK_EX) === false) throw new RuntimeException('Could not write config.php.');
        header('Location: ' . url('admin/login'));
        exit;
    } catch (Throwable $e) {
        try { if (Database::pdo()->inTransaction()) Database::pdo()->rollBack(); } catch (Throwable) {}
        $error = $e->getMessage();
    }
}
$field = fn(string $n, string $label, string $type = 'text') => '<div class="mb-2"><label class="form-label" for="' . $n . '">' . $label . '</label><input class="form-control" type="' . $type . '" id="' . $n . '" name="' . $n . '" value="' . ($type === 'password' ? '' : e((string)$in[$n])) . '"></div>';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Install</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><form method="post" class="container py-4" style="max-width:520px"><h1 class="h4">Website installer</h1><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif ?><?= Csrf::field() ?>
<h2 class="h6 mt-3">MySQL database</h2><?= $field('host', 'Host') . $field('name', 'Database name') . $field('user', 'Username') . $field('pass', 'Password', 'password') ?>
<h2 class="h6 mt-3">Website and administrator</h2><?= $field('app_url', 'Website URL') . $field('admin_name', 'Your name') . $field('admin_email', 'Admin email', 'email') . $field('admin_pass', 'Admin password (10+ characters)', 'password') ?>
<button class="btn btn-primary w-100 mt-2">Install</button></form></body></html>
