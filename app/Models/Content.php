<?php
namespace App\Models;
use App\Core\Database;

/** Read side of the public site. */
final class Content
{
    private static array $memo = [];

    public static function services(): array
    {
        return self::$memo['services'] ??= array_map(function (array $s) {
            foreach (['items', 'prices', 'faqs'] as $k) $s[$k] = json_decode($s[$k] ?? '', true) ?: [];
            return $s;
        }, Database::all("SELECT s.*, c.slug cat_slug FROM services s LEFT JOIN categories c ON c.id=s.category_id WHERE s.status='published' ORDER BY s.sort, s.id"));
    }
    public static function categories(string $type): array
    {
        return self::$memo["cat$type"] ??= Database::all('SELECT * FROM categories WHERE type=? ORDER BY sort,id', [$type]);
    }
    public static function posts(string $where = '1', array $p = [], int $limit = 200): array
    {
        return Database::all("SELECT p.*, c.slug cat_slug, c.name cat_name, u.name author FROM posts p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN users u ON u.id=p.author_id WHERE p.status='published' AND p.published_at<=NOW() AND $where ORDER BY p.published_at DESC, p.id LIMIT $limit", $p);
    }
    public static function sections(int $pageId): array
    {
        return array_map(fn($r) => ['type' => $r['type'], 'data' => json_decode($r['data'] ?: '[]', true) ?: []],
            Database::all('SELECT * FROM sections WHERE page_id=? AND active=1 ORDER BY sort,id', [$pageId]));
    }
    /** Menu as a tree for one location. */
    public static function menu(string $location): array
    {
        $rows = Database::all('SELECT * FROM menus WHERE location=? AND active=1 ORDER BY sort,id', [$location]);
        $kids = [];
        foreach ($rows as $r) $kids[(int)$r['parent_id']][] = $r;
        return array_map(fn($r) => $r + ['children' => $kids[(int)$r['id']] ?? []], $kids[0] ?? []);
    }
}
