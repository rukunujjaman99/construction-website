<?php
namespace App\Core;

final class Auth
{
    public const PERMISSIONS = [
        'pages' => 'Edit pages and sections', 'services' => 'Manage services', 'posts' => 'Write blog posts (own)',
        'posts_all' => 'Edit all posts and publish', 'menus' => 'Manage menus', 'media' => 'Media library',
        'enquiries' => 'Read and manage enquiries', 'reviews' => 'Manage client reviews', 'settings' => 'Website settings', 'seo' => 'SEO manager and redirects', 'code' => 'Header, body and footer code (can run scripts on the whole site)',
        'users' => 'Manage users', 'roles' => 'Manage roles and permissions',
    ];
    private static ?array $user = null;

    public static function user(): ?array
    {
        if (self::$user) return self::$user;
        if (empty($_SESSION['uid'])) return null;
        $u = Database::one('SELECT u.*, r.name role_name, r.permissions, r.is_super FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.active=1', [$_SESSION['uid']]);
        // a password change signs out every other session
        if (!$u || !hash_equals($_SESSION['sig'] ?? '', hash('sha256', $u['password']))) return null;
        return self::$user = $u;
    }
    public static function can(string $perm): bool
    {
        $u = self::user();
        return $u && ($u['is_super'] || in_array($perm, json_decode($u['permissions'] ?: '[]', true) ?: [], true));
    }
    /** Returns null on success, otherwise an error message. */
    public static function attempt(string $email, string $password): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        Database::run('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 15 MINUTE');
        if ((int)Database::value('SELECT COUNT(*) FROM login_attempts WHERE ip=? OR email=?', [$ip, $email]) >= 7)
            return 'Too many attempts. Try again in 15 minutes.';
        $u = Database::one('SELECT * FROM users WHERE email=? AND active=1', [$email]);
        if (!$u || !password_verify($password, $u['password'])) {
            Database::run('INSERT INTO login_attempts(ip,email) VALUES(?,?)', [$ip, mb_substr($email, 0, 190)]);
            return 'Wrong email or password.';
        }
        Database::run('DELETE FROM login_attempts WHERE ip=? OR email=?', [$ip, $email]);
        self::login($u);
        Database::run('UPDATE users SET last_login=NOW() WHERE id=?', [$u['id']]);
        return null;
    }
    public static function login(array $u): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id'];
        $_SESSION['sig'] = hash('sha256', $u['password']);
        self::$user = null;
    }
    public static function logout(): void { $_SESSION = []; session_regenerate_id(true); self::$user = null; }
}
