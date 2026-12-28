<?php
namespace App;
use App\Core\{Html, Model, Settings};

/** Loads the starting content from app/seed.json on first install. */
final class Seeder
{
    public function run(): void
    {
        $seed = json_decode(file_get_contents(ROOT . '/app/seed.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($seed['roles'] as $r) Model::of('roles')->insert(['name' => $r[0], 'permissions' => json_encode($r[1]), 'is_super' => $r[2]]);
        foreach ($seed['settings'] as $k => $v) Settings::set($k, (string)$v);
        $cat = [];
        foreach ($seed['categories'] as $i => [$type, $slug, $name]) $cat["$type:$slug"] = Model::of('categories')->insert(['type' => $type, 'slug' => $slug, 'name' => $name, 'sort' => $i]);
        $svc = [];
        foreach ($seed['services'] as $s) {
            $s['category_id'] = $cat['service:' . $s['category']];
            unset($s['category']);
            foreach (['items', 'prices', 'faqs'] as $k) $s[$k] = json_encode($s[$k] ?? [], JSON_UNESCAPED_UNICODE);
            $svc[$s['slug']] = Model::of('services')->insert($s);
        }
        foreach ($seed['posts'] as $p) {
            $p['category_id'] = $cat['post:' . $p['category']] ?? null;
            $p['service_id'] = $svc[$p['service']] ?? null;
            unset($p['category'], $p['service']);
            $p['body'] = Html::clean($p['body']);
            Model::of('posts')->insert($p);
        }
        foreach ($seed['pages'] as $pg) {
            $sections = $pg['sections'];
            unset($pg['sections']);
            $id = Model::of('pages')->insert($pg);
            foreach ($sections as $i => $s) Model::of('sections')->insert(['page_id' => $id, 'type' => $s[0], 'sort' => $i + 1, 'data' => json_encode((object)$s[1], JSON_UNESCAPED_UNICODE)]);
        }
        foreach ($seed['menus'] as $i => $m) Model::of('menus')->insert($m + ['sort' => ($i + 1) * 10]);
        foreach ($seed['redirects'] as $from => $to) Model::of('redirects')->insert(['from_path' => $from, 'to_path' => $to]);
        foreach ($seed['media'] as $path) Model::of('media')->insert(['path' => $path, 'alt' => pathinfo($path, PATHINFO_FILENAME), 'size' => (int)@filesize(ROOT . '/' . $path)]);
    }
}
