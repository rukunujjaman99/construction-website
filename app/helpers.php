<?php
use App\Core\Settings;

function e(mixed $v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function base_path(): string {
    static $b = null;
    return $b ??= rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/.');
}
/** Turn a stored link into a browser URL. External, tel:, mailto: and #anchor links are kept. */
function url(?string $path = ''): string {
    $path = trim((string)$path);
    if ($path !== '' && ($path[0] === '#' || preg_match('#^(https?:|tel:|mailto:|//)#i', $path))) return $path;
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $path)) return '#';   // blocks javascript: and data:
    return base_path() . '/' . ltrim($path, '/');
}
function full_url(string $path = ''): string {
    if (preg_match('#^https?://#i', $path)) return $path;
    $cfg = is_file(ROOT . '/config.php') ? require ROOT . '/config.php' : [];
    return rtrim($cfg['app_url'] ?? '', '/') . '/' . ltrim($path, '/');
}
/** A fixed website word, replaced by the editor's wording when set. */
function t(string $s): string {
    static $map = null;
    $map ??= json_decode(setting('texts'), true) ?: [];
    return (string)(($map[$s] ?? '') !== '' ? $map[$s] : $s);
}
/** Video ID from any usual YouTube link (watch, youtu.be, shorts, embed, live) or a bare ID. */
function youtube_id(?string $v): string {
    $v = trim((string)$v);
    if (preg_match('/^[\w-]{11}$/', $v)) return $v;
    if (!preg_match('#^(?:https?://)?(?:www\.|m\.|music\.)?(?:youtube\.com|youtube-nocookie\.com|youtu\.be)/(.+)$#i', $v, $m)) return '';
    if (preg_match('#(?:^watch\?(?:[^\#]*&)?v=|^(?:shorts|embed|live|v)/)([\w-]{11})(?![\w-])#', $m[1], $id)) return $id[1];
    return stripos($v, 'youtu.be/') !== false && preg_match('#^([\w-]{11})(?![\w-])#', $m[1], $id) ? $id[1] : '';
}
/** Asset URL that changes when the file changes, so browsers never keep an old copy. */
function asset(string $path): string { return url($path) . '?v=' . (int)@filemtime(ROOT . '/' . $path); }
function setting(string $key, string $default = ''): string { return Settings::get($key, $default); }
/** Escape a heading; *word* becomes highlighted, new lines become <br>. */
function hl(?string $t): string { return nl2br(preg_replace('/\*(.+?)\*/s', '<em>$1</em>', e($t)), false); }
function lines(?string $t): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$t)), 'strlen')); }
function slugify(string $t): string { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($t)), '-') ?: 'item-' . bin2hex(random_bytes(3)); }
function wa_number(): string { return preg_replace('/\D/', '', setting('whatsapp')); }
function wa_link(string $text = ''): string { return 'https://wa.me/' . wa_number() . ($text !== '' ? '?text=' . rawurlencode($text) : ''); }
function tel_link(): string { return 'tel:' . preg_replace('/[^0-9+]/', '', setting('phone')); }
/** Placeholders usable in any text: {phone} {email} {address} {uen} {site} */
function tokens(string $t): string {
    return strtr($t, ['{phone}' => setting('phone'), '{email}' => setting('email'), '{address}' => setting('address'), '{uen}' => setting('uen'), '{site}' => setting('site_name'), '{tel}' => tel_link(), '{wa}' => wa_link()]);
}
/** Make root-relative links inside stored HTML work in a sub folder. */
function content_html(?string $h): string { return preg_replace('#\b(href|src)="/(?!/)#', '$1="' . base_path() . '/', tokens((string)$h)); }
function img_tag(?string $src, string $alt = '', string $class = '', bool $lazy = true): string {
    return '<img src="' . e(url($src)) . '" alt="' . e($alt) . '"' . ($class ? ' class="' . e($class) . '"' : '') . ($lazy ? ' loading="lazy"' : '') . '>';
}
