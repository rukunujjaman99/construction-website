<?php
namespace App;
use App\Core\{Database, Model, Settings};

/** Brings an existing database up to date. Runs by itself after new files are uploaded. */
final class Upgrade
{
    public const VERSION = 4;

    public static function run(): void
    {
        $from = (int)Settings::get('db_version', '0');
        if ($from >= self::VERSION) return;
        if (!Database::value("SELECT GET_LOCK('cms_upgrade', 10)")) return;
        try {
            foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r", '', file_get_contents(ROOT . '/app/schema.sql'))))) as $sql) Database::pdo()->exec($sql);
            $home = Model::of('pages')->first('slug=?', ['home']);
            // each step runs only once, so a section the owner deleted never comes back
            if ($home && $from < 3) {
                $id = (int)$home['id'];
                $m = Model::of('sections');
                if (!$m->count('page_id=? AND type=?', [$id, 'reviews'])) {
                    $before = $m->first('page_id=? AND type=?', [$id, 'service_cards']);
                    $sort = $before ? (int)$before['sort'] : 2;
                    Database::run('UPDATE sections SET sort=sort+1 WHERE page_id=? AND sort>=?', [$id, $sort]);
                    $m->insert(['page_id' => $id, 'type' => 'reviews', 'sort' => $sort, 'data' => json_encode(['kicker' => 'Testimonials', 'title' => 'What Our *Clients Say*', 'text' => '', 'anchor' => 'reviews', 'style' => 'a'])]);
                }
                if (!$m->count('page_id=? AND type=?', [$id, 'coverage'])) {
                    $m->insert(['page_id' => $id, 'type' => 'coverage', 'sort' => 1 + (int)Database::value('SELECT COALESCE(MAX(sort),0) FROM sections WHERE page_id=?', [$id]),
                        'data' => json_encode(['kicker' => 'Coverage', 'title' => Settings::get('coverage_title'), 'text' => Settings::get('coverage_text'), 'areas' => Settings::get('coverage_areas'), 'anchor' => 'coverage', 'style' => 'a'])]);
                }
            }
            if ($home && $from < 4) {
                $id = (int)$home['id'];
                $m = Model::of('sections');
                if (!$m->count('page_id=? AND type=?', [$id, 'awards'])) {
                    $before = $m->first('page_id=? AND type=?', [$id, 'faq']);
                    $sort = $before ? (int)$before['sort'] : 1 + (int)Database::value('SELECT COALESCE(MAX(sort),0) FROM sections WHERE page_id=?', [$id]);
                    Database::run('UPDATE sections SET sort=sort+1 WHERE page_id=? AND sort>=?', [$id, $sort]);
                    $m->insert(['page_id' => $id, 'type' => 'awards', 'sort' => $sort, 'data' => json_encode(['kicker' => 'Achievements', 'title' => 'Awards & *Recognitions*', 'text' => '', 'anchor' => 'awards', 'style' => 'a', 'items' => []])]);
                }
            }
            if ($from < 3) foreach (Model::of('roles')->all('id', "name IN ('Admin','Editor')") as $r) {
                $p = json_decode($r['permissions'] ?: '[]', true) ?: [];
                if (!in_array('reviews', $p, true)) Model::of('roles')->update((int)$r['id'], ['permissions' => json_encode([...$p, 'reviews'])]);
            }
            Settings::set('db_version', (string)self::VERSION);
        } finally { Database::value("SELECT RELEASE_LOCK('cms_upgrade')"); }
    }
}
