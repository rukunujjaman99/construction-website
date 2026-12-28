<?php
namespace App\Controllers;
use App\Core\{Auth, Csrf, Database, Fields, Html, Mailer, Model, Settings, Upload, View};
use App\{Sections, Texts};

final class Admin
{
    private const RESERVED = ['admin', 'assets', 'uploads', 'app', 'enquiry', 'install', 'services', 'blog', 'index'];

    public function handle(array $p): void
    {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        $section = $p[0] ?? 'dashboard';
        $post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
        if ($post && !Csrf::valid()) {
            // an over-sized upload empties $_POST, so the token is missing too
            $this->flash('The form expired or the upload was too large. Please try again.', 'danger');
            $this->go(Auth::user() ? $section : 'login');
        }
        if ($section === 'login') { $this->login($post); return; }
        if (!Auth::user()) $this->go('login');
        if ($section === 'logout' && $post) { Auth::logout(); $this->go('login'); }

        $action = $p[1] ?? 'index';
        $id = (int)($p[2] ?? 0);
        $need = ['pages' => 'pages', 'services' => 'services', 'categories' => null, 'posts' => null, 'menus' => 'menus', 'media' => null,
                 'enquiries' => 'enquiries', 'settings' => 'settings', 'header' => null, 'footer' => null, 'reviews' => 'reviews', 'texts' => 'settings', 'seo' => 'seo', 'redirects' => 'seo', 'users' => 'users', 'roles' => 'roles', 'dashboard' => null, 'profile' => null];
        if (!array_key_exists($section, $need)) { http_response_code(404); $this->page('Not found', '<p>This screen does not exist.</p>'); return; }
        if ($need[$section] && !Auth::can($need[$section])) $this->deny();
        if ($section === 'posts' && !Auth::can('posts') && !Auth::can('posts_all')) $this->deny();
        if ($section === 'categories' && !Auth::can('services') && !Auth::can('posts_all')) $this->deny();
        if (($section === 'header' || $section === 'footer') && !Auth::can('menus') && !Auth::can('settings')) $this->deny();
        if ($section === 'media' && !array_filter(['media', 'pages', 'services', 'posts', 'posts_all', 'settings'], Auth::can(...))) $this->deny();

        try { $this->$section($action, $id, $post); }
        catch (\PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;
            $this->flash('That name, slug or email is already in use, or the item is still linked to something else.', 'danger');
            $this->go($section);
        }
        catch (\RuntimeException $e) { $this->flash($e->getMessage(), 'danger'); $this->go($section); }
    }

    /* ---------- helpers ---------- */
    private function go(string $to): never { header('Location: ' . url("admin/$to")); exit; }
    private function deny(): never { http_response_code(403); $this->page('No access', '<p>Your role does not allow this.</p>'); exit; }
    private function flash(string $m, string $type = 'success'): void { $_SESSION['flash'][] = [$type, $m]; }
    private function page(string $title, string $body): void { echo View::make('admin/layout', ['title' => $title, 'body' => $body]); }
    private function form(string $title, array $fields, array $values, string $extra = '', string $back = ''): void
    {
        $this->page($title, View::make('admin/form', compact('fields', 'values', 'extra', 'back')));
    }
    private function table(string $title, array $head, array $rows, ?string $new = null, string $note = ''): void
    {
        $this->page($title, View::make('admin/table', compact('head', 'rows', 'new', 'note')));
    }
    private function actions(string $section, int $id, ?string $view = null, bool $delete = true): string
    {
        $o = '<div class="d-flex gap-1 justify-content-end">';
        if ($view !== null) $o .= '<a class="btn btn-sm btn-light" target="_blank" href="' . e(url($view)) . '" title="View"><i class="bi bi-eye"></i></a>';
        $o .= '<a class="btn btn-sm btn-primary" href="' . e(url("admin/$section/edit/$id")) . '">Edit</a>';
        if ($delete) $o .= $this->postButton("$section/delete/$id", '<i class="bi bi-trash"></i>', 'outline-danger', 'Delete this item?');
        return $o . '</div>';
    }
    private function postButton(string $to, string $label, string $style = 'light', string $confirm = ''): string
    {
        return '<form method="post" action="' . e(url("admin/$to")) . '" class="d-inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . Csrf::field() . '<button class="btn btn-sm btn-' . $style . '">' . $label . '</button></form>';
    }
    private function badge(string $status): string
    {
        $c = ['published' => 'success', 'draft' => 'secondary', 'pending' => 'warning', 'new' => 'danger', 'read' => 'info', 'done' => 'success', 'spam' => 'dark'][$status] ?? 'secondary';
        return '<span class="badge text-bg-' . $c . '">' . e(ucfirst($status)) . '</span>';
    }
    private function uniqueSlug(string $table, string $slug, int $id): string
    {
        $base = $slug = slugify($slug);
        for ($i = 2; Model::of($table)->count('slug=? AND id<>?', [$slug, $id]); $i++) $slug = "$base-$i";
        return $slug;
    }
    private function uniqueCategorySlug(string $name, string $type): string
    {
        $base = $slug = slugify($name);
        for ($i = 2; Model::of('categories')->count('slug=? AND type=?', [$slug, $type]); $i++) $slug = "$base-$i";
        return $slug;
    }
    private function moved(string $from, string $to): void
    {
        Database::run('DELETE FROM redirects WHERE from_path IN (?,?)', [$from, $to]);
        Database::run('UPDATE redirects SET to_path=? WHERE to_path=?', [$to, $from]);
        Model::of('redirects')->insert(['from_path' => $from, 'to_path' => $to]);
    }
    private function options(string $table, string $label, string $where = '1', array $p = [], bool $none = true): array
    {
        $o = $none ? ['' => '— none —'] : [];
        foreach (Model::of($table)->all("$label", $where, $p) as $r) $o[$r['id']] = $r[$label];
        return $o;
    }
    private function password(string $pw): string
    {
        if (mb_strlen($pw) < 10) throw new \RuntimeException('Password must be at least 10 characters.');
        return password_hash($pw, PASSWORD_DEFAULT);
    }

    /* ---------- login, dashboard, profile ---------- */
    private function login(bool $post): void
    {
        if (Auth::user()) $this->go('dashboard');
        $error = $post ? Auth::attempt(trim((string)($_POST['email'] ?? '')), (string)($_POST['password'] ?? '')) : null;
        if ($post && !$error) $this->go('dashboard');
        echo View::make('admin/login', ['error' => $error]);
    }
    private function dashboard(): void
    {
        $posts = Auth::can('posts') || Auth::can('posts_all');
        $cards = [];
        if (Auth::can('enquiries')) $cards[] = ['New enquiries', 'enquiries', Model::of('enquiries')->count("status='new'"), 'envelope-exclamation', 'danger'];
        if (Auth::can('pages')) $cards[] = ['Pages', 'pages', Model::of('pages')->count(), 'file-earmark-richtext', 'primary'];
        if (Auth::can('services')) $cards[] = ['Services', 'services', Model::of('services')->count(), 'tools', 'warning'];
        if ($posts) $cards[] = ['Blog posts', 'posts', Model::of('posts')->count(), 'journal-text', 'success'];
        $quick = array_values(array_filter([
            Auth::can('pages') ? ['pages/edit', 'file-earmark-plus', 'New page'] : null,
            Auth::can('services') ? ['services/edit', 'tools', 'New service'] : null,
            $posts ? ['posts/edit', 'pencil-square', 'New blog post'] : null,
            Auth::can('reviews') ? ['reviews/edit', 'star', 'New review'] : null,
            Auth::can('media') ? ['media', 'cloud-upload', 'Upload images'] : null,
            Auth::can('menus') ? ['header', 'list-nested', 'Edit menus'] : null,
            Auth::can('seo') ? ['seo', 'graph-up-arrow', 'SEO manager'] : null,
        ]));
        $latest = $chart = null;
        if (Auth::can('enquiries')) {
            $latest = Model::of('enquiries')->all('id DESC LIMIT 6', "status<>'spam'");
            $days = array_column(Database::all("SELECT DATE(created_at) d, COUNT(*) n FROM enquiries WHERE status<>'spam' AND created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(created_at)"), 'n', 'd');
            $today = Database::value('SELECT CURDATE()');
            for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("$today -$i day")); $chart[$d] = (int)($days[$d] ?? 0); }
        }
        $todo = [];
        if (is_file(ROOT . '/install.php') && Auth::can('settings')) $todo[] = ['Delete install.php from the server', 'dashboard'];
        if (Auth::can('enquiries') && Auth::can('settings') && setting('notify_email') === '') $todo[] = ['Add an email address to receive enquiries by mail', 'settings/email'];
        if (Auth::can('settings') && in_array('#', array_map(fn($k) => setting($k), ['facebook', 'youtube', 'linkedin', 'instagram']), true)) $todo[] = ['Add your real social media links', 'footer'];
        if (setting('mail_last_error') !== '' && Auth::can('settings')) $todo[] = ['The last enquiry email failed to send', 'settings/email'];
        if (setting('seo_index', '1') !== '1' && Auth::can('seo')) $todo[] = ['Search engines are currently blocked', 'seo/general'];
        $seo = null;
        if (Auth::can('seo')) { $rows = $this->seoRows(); $seo = [count($rows), count(array_filter($rows, fn($r) => !$r['issues']))]; }
        $this->page('Dashboard', View::make('admin/dashboard', compact('cards', 'quick', 'latest', 'chart', 'todo', 'seo')));
    }
    private function profile(string $a, int $id, bool $post): void
    {
        $me = Auth::user();
        if ($post) {
            if (!password_verify((string)($_POST['current'] ?? ''), $me['password'])) throw new \RuntimeException('Current password is not correct.');
            $d = ['name' => trim((string)$_POST['name']) ?: $me['name']];
            if (!empty($_POST['password'])) $d['password'] = $this->password((string)$_POST['password']);
            Model::of('users')->update((int)$me['id'], $d);
            if (isset($d['password'])) Auth::login(['id' => $me['id'], 'password' => $d['password']]);
            $this->flash('Profile saved.');
            $this->go('profile');
        }
        $this->form('My profile', [['name', 'Name', 'text'], ['password', 'New password', 'password', null, 'Leave empty to keep it. At least 10 characters.'], ['current', 'Current password (required)', 'password']], ['name' => $me['name']]);
    }

    /* ---------- pages and sections ---------- */
    private function pages(string $a, int $id, bool $post): void
    {
        $pages = Model::of('pages');
        $fields = [['title', 'Title', 'text'], ['slug', 'URL slug', 'text', null, 'Leave empty to build it from the title.'],
            ['status', 'Status', 'select', ['published' => 'Published', 'draft' => 'Draft']], ['show_form', 'Show the enquiry form at the bottom', 'check'], ['show_coverage', 'Show the coverage areas', 'check'], ...Fields::seo()];
        if ($a === 'index') {
            $rows = array_map(fn($r) => [e($r['title']), '<code>/' . e($r['slug'] === 'home' ? '' : $r['slug']) . '</code>', $this->badge($r['status']),
                $this->actions('pages', (int)$r['id'], $r['slug'] === 'home' ? '' : $r['slug'], $r['template'] !== 'system')], $pages->all('id'));
            $this->table('Pages', ['Title', 'URL', 'Status', ''], $rows, 'pages/edit');
            return;
        }
        if ($a === 'section') { $this->section($id, $post); return; }
        if ($a === 'reorder' && $post) {
            foreach (array_values((array)($_POST['ids'] ?? [])) as $n => $x) Database::run('UPDATE sections SET sort=? WHERE id=? AND page_id=?', [$n + 1, (int)$x, $id]);
            header('Content-Type: application/json');
            echo json_encode(['ok' => true]);
            return;
        }
        $page = $id ? $pages->find($id) : null;
        if ($id && !$page) $this->go('pages');
        if ($a === 'delete' && $post) {
            if ($page['template'] === 'system') throw new \RuntimeException('Built-in pages cannot be deleted.');
            $pages->delete($id);
            $this->flash('Page deleted.');
            $this->go('pages');
        }
        if ($a === 'add-section' && $post && $page) {
            $type = (string)($_POST['type'] ?? '');
            if (!isset(Sections::types()[$type])) $this->go("pages/edit/$id");
            $sid = Model::of('sections')->insert(['page_id' => $id, 'type' => $type, 'data' => json_encode(Fields::clean(Sections::types()[$type][1], [])), 'sort' => 1 + (int)Database::value('SELECT COALESCE(MAX(sort),0) FROM sections WHERE page_id=?', [$id]), 'active' => 0]);
            $this->flash('Section added as hidden. Fill it in, switch it on and save.');
            $this->go("pages/section/$sid");
        }
        if ($post) {
            $d = Fields::clean($fields, $_POST);
            if ($d['title'] === '') throw new \RuntimeException('Title is required.');
            if ($page && $page['template'] === 'system') { $d['slug'] = $page['slug']; $d['status'] = 'published'; }
            else {
                $slug = slugify($d['slug'] ?: $d['title']);
                if (in_array($slug, self::RESERVED, true) || $slug === 'home') $slug .= '-page';
                $d['slug'] = $this->uniqueSlug('pages', $slug, $id);
            }
            if ($page) { $pages->update($id, $d); if ($page['slug'] !== $d['slug']) $this->moved($page['slug'], $d['slug']); }
            else $id = $pages->insert($d);
            $this->flash('Page saved.');
            $this->go("pages/edit/$id");
        }
        $values = $page ?? ['status' => 'published', 'show_form' => 1, 'show_coverage' => 0];
        if ($page && $page['template'] === 'system') $fields = array_values(array_filter($fields, fn($f) => !in_array($f[0], ['slug', 'status'])));
        $sections = $page ? Model::of('sections')->all('sort,id', 'page_id=?', [$id]) : [];
        $this->page($page ? 'Edit page: ' . $page['title'] : 'New page', View::make('admin/page', compact('page', 'sections', 'fields', 'values')));
    }
    private function section(int $sid, bool $post): void
    {
        $m = Model::of('sections');
        $s = $m->find($sid);
        if (!$s) $this->go('pages');
        $types = Sections::types();
        [$label, $fields] = $types[$s['type']] ?? [$s['type'], []];
        $pid = (int)$s['page_id'];
        if ($post) {
            $op = $_POST['op'] ?? 'save';
            if ($op === 'delete') { $m->delete($sid); $this->flash('Section removed.'); $this->go("pages/edit/$pid"); }
            if ($op === 'toggle') { $m->update($sid, ['active' => $s['active'] ? 0 : 1]); $this->go("pages/edit/$pid"); }
            if ($op === 'up' || $op === 'down') {
                $ids = array_column($m->all('sort,id', 'page_id=?', [$pid]), 'id');
                $i = array_search($sid, $ids);
                $j = $op === 'up' ? $i - 1 : $i + 1;
                if ($i !== false && isset($ids[$j])) [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
                foreach ($ids as $n => $x) $m->update((int)$x, ['sort' => $n + 1]);
                $this->go("pages/edit/$pid");
            }
            $m->update($sid, ['data' => json_encode(Fields::clean($fields, $_POST['data'] ?? []), JSON_UNESCAPED_UNICODE), 'active' => empty($_POST['active']) ? 0 : 1]);
            Database::run('UPDATE pages SET updated_at=NOW() WHERE id=?', [$pid]);
            foreach ((array)($_POST['data']['items'] ?? []) as $v) if (is_array($v) && trim((string)($v['youtube'] ?? '')) !== '' && !youtube_id($v['youtube'])) $this->flash('Not a YouTube video link: ' . mb_substr((string)$v['youtube'], 0, 80), 'danger');
            $this->flash('Section saved.');
            $this->go("pages/section/$sid");
        }
        $data = json_decode($s['data'] ?: '[]', true) ?: [];
        $html = '<form method="post" class="card card-body">' . Csrf::field() . Fields::render([['active', 'Show this section on the website', 'check']], ['active' => $s['active']])
            . ($fields ? Fields::render($fields, $data, 'data') : '<p class="text-muted">This section takes its content from Settings.</p>')
            . '<div class="save-bar"><button class="btn btn-primary">Save section</button> <a class="btn btn-light" href="' . e(url("admin/pages/edit/$pid")) . '">Back to page</a></div></form>';
        $this->page($label, $html);
    }

    /* ---------- services ---------- */
    private function services(string $a, int $id, bool $post): void
    {
        $m = Model::of('services');
        if ($a === 'index') {
            $rows = array_map(fn($r) => [(int)$r['sort'], '<i class="bi bi-' . e($r['icon']) . ' me-2"></i>' . e($r['title']), $this->badge($r['status']), $this->actions('services', (int)$r['id'], 'services/' . $r['slug'])], $m->all('sort,id'));
            $this->table('Services', ['Order', 'Service', 'Status', ''], $rows, 'services/edit', 'Published services appear in the menu, service cards, service list and footer automatically.');
            return;
        }
        $row = $id ? $m->find($id) : null;
        if ($id && !$row) $this->go('services');
        if ($a === 'delete' && $post) { $m->delete($id); Database::run('UPDATE posts SET service_id=NULL WHERE service_id=?', [$id]); $this->flash('Service deleted.'); $this->go('services'); }
        $fields = [['title', 'Service name', 'text'], ['slug', 'URL slug', 'text'], ['category_id', 'Category (used by the filters)', 'select', $this->options('categories', 'name', "type='service'")],
            ['icon', 'Icon name', 'text', null, 'Bootstrap Icons name, e.g. tools, water, lightning-charge'], ['sort', 'Order', 'number'], ['status', 'Status', 'select', ['published' => 'Published', 'draft' => 'Draft']],
            ['_c', 'Card and list', 'heading'], ['image', 'Card image', 'image'], ['card_title', 'Card title (optional)', 'text'], ['card_points', 'Card points', 'lines'], ['more_points', 'Extra points behind See More', 'lines'],
            ['menu_heading', 'Menu panel heading', 'text'], ['menu_links', 'Sub-menu links', 'lines', null, 'One per line as Label|anchor. The anchor matches a tab below.'],
            ['_d', 'Detail page', 'heading'], ['hero_image', 'Banner image', 'image'], ['tagline', 'Tagline', 'text'], ['overview', 'Overview', 'textarea'], ['highlights', 'Highlights', 'lines'],
            ['items', 'Service tabs', 'repeater', [['title', 'Title', 'text'], ['anchor', 'Anchor', 'text'], ['image', 'Image', 'image'], ['text', 'Description', 'textarea'], ['problems', 'Problems we solve', 'lines'], ['included', 'What is included', 'lines']]],
            ['prices', 'Price table', 'repeater', [['label', 'Service', 'text'], ['price', 'Price', 'text']], 'Leave empty to show “On quotation” for every tab.'],
            ['price_note', 'Note under the price table', 'textarea'], ['quote_options', 'Quote builder options', 'lines', null, 'Leave empty to use the tab titles.'],
            ['faqs', 'FAQs', 'repeater', [['q', 'Question', 'text'], ['a', 'Answer', 'textarea']]], ...Fields::seo()];
        if ($post) {
            $d = Fields::clean($fields, $_POST);
            if ($d['title'] === '') throw new \RuntimeException('Service name is required.');
            $d['slug'] = $this->uniqueSlug('services', $d['slug'] ?: $d['title'], $id);
            $d['category_id'] = $d['category_id'] ?: null;
            foreach (['items', 'prices', 'faqs'] as $k) $d[$k] = json_encode($d[$k], JSON_UNESCAPED_UNICODE);
            if ($row) { $m->update($id, $d); if ($row['slug'] !== $d['slug']) $this->moved("services/{$row['slug']}", "services/{$d['slug']}"); }
            else $id = $m->insert($d);
            $this->flash('Service saved.');
            $this->go("services/edit/$id");
        }
        $values = $row ?? ['status' => 'published', 'icon' => 'tools', 'sort' => $m->count() + 1];
        foreach (['items', 'prices', 'faqs'] as $k) $values[$k] = json_decode($values[$k] ?? '', true) ?: [];
        $this->form($row ? 'Edit service: ' . $row['title'] : 'New service', $fields, $values, '', 'services');
    }

    /* ---------- blog ---------- */
    private function posts(string $a, int $id, bool $post): void
    {
        $m = Model::of('posts');
        $all = Auth::can('posts_all');
        $uid = (int)Auth::user()['id'];
        if ($a === 'index') {
            $list = $all ? $m->all('COALESCE(published_at,updated_at) DESC, id') : $m->all('id DESC', 'author_id=?', [$uid]);
            $rows = array_map(fn($r) => [e($r['title']), $r['published_at'] ? date('d M Y', strtotime($r['published_at'])) : '—', $this->badge($r['status']),
                ($all || $r['status'] !== 'published') ? $this->actions('posts', (int)$r['id'], 'blog/' . $r['slug']) : '<div class="text-end text-muted small">Published</div>'], $list);
            $this->table('Blog posts', ['Title', 'Date', 'Status', ''], $rows, 'posts/edit');
            return;
        }
        $row = $id ? $m->find($id) : null;
        if ($id && !$row) $this->go('posts');
        // authors may only touch their own unpublished posts
        if ($row && !$all && ((int)$row['author_id'] !== $uid || $row['status'] === 'published')) $this->deny();
        if ($a === 'delete' && $post) { $m->delete($id); $this->flash('Post deleted.'); $this->go('posts'); }
        $status = ['draft' => 'Draft', 'pending' => 'Ready for review'] + ($all ? ['published' => 'Published'] : []);
        $fields = [['title', 'Title', 'text'], ['slug', 'URL slug', 'text'], ['category_id', 'Category', 'select', $this->options('categories', 'name', "type='post'")],
            ['service_id', 'Related service', 'select', $this->options('services', 'title')], ['status', 'Status', 'select', $status],
            ['published_at', 'Publish date', 'datetime', null, 'A future date schedules the post.'], ['image', 'Cover image', 'image'], ['excerpt', 'Short summary', 'textarea'],
            ['intro', 'Overview', 'textarea'], ['checklist', 'What to check (tick list)', 'lines'], ['advice', 'Our advice', 'textarea'], ['body', 'More content', 'html', null, 'Use H2 headings with an id to add them to the page contents.'], ...Fields::seo()];
        if ($post) {
            $d = Fields::clean($fields, $_POST);
            if ($d['title'] === '') throw new \RuntimeException('Title is required.');
            $d['slug'] = $this->uniqueSlug('posts', $d['slug'] ?: $d['title'], $id);
            $d['category_id'] = $d['category_id'] ?: null;
            $d['service_id'] = $d['service_id'] ?: null;
            if ($d['status'] === 'published' && !$d['published_at']) $d['published_at'] = date('Y-m-d H:i:s');
            if ($row) { $m->update($id, $d); if ($row['slug'] !== $d['slug']) $this->moved("blog/{$row['slug']}", "blog/{$d['slug']}"); }
            else $id = $m->insert($d + ['author_id' => $uid]);
            $this->flash('Post saved.');
            $this->go("posts/edit/$id");
        }
        $this->form($row ? 'Edit post' : 'New post', $fields, $row ?? ['status' => 'draft'], '', 'posts');
    }

    private function categories(string $a, int $id, bool $post): void
    {
        $m = Model::of('categories');
        $fields = [['name', 'Name', 'text'], ['type', 'Used for', 'select', ['service' => 'Services', 'post' => 'Blog posts']], ['sort', 'Order', 'number']];
        if ($a === 'index') {
            $rows = array_map(fn($r) => [e($r['name']), $r['type'] === 'post' ? 'Blog' : 'Services', (int)$r['sort'], $this->actions('categories', (int)$r['id'])], $m->all('type,sort,id'));
            $this->table('Categories', ['Name', 'Used for', 'Order', ''], $rows, 'categories/edit');
            return;
        }
        if ($a === 'delete' && $post) {
            Database::run('UPDATE services SET category_id=NULL WHERE category_id=?', [$id]);
            Database::run('UPDATE posts SET category_id=NULL WHERE category_id=?', [$id]);
            $m->delete($id);
            $this->flash('Category deleted.');
            $this->go('categories');
        }
        if ($post) {
            $d = Fields::clean($fields, $_POST);
            if ($d['name'] === '') throw new \RuntimeException('Name is required.');
            // keep the slug on edit so filter links stay the same
            $id ? $m->update($id, $d) : $m->insert($d + ['slug' => $this->uniqueCategorySlug($d['name'], $d['type'])]);
            $this->flash('Category saved.');
            $this->go('categories');
        }
        $this->form($id ? 'Edit category' : 'New category', $fields, ($id ? $m->find($id) : null) ?? [], '', 'categories');
    }

    /* ---------- client reviews and website texts ---------- */
    private function reviews(string $a, int $id, bool $post): void
    {
        $m = Model::of('reviews');
        if ($a === 'index') {
            $rows = array_map(fn($r) => [(int)$r['sort'], e($r['name']), str_repeat('★', (int)$r['rating']), e(mb_strimwidth((string)$r['body'], 0, 70, '…')), $this->badge($r['active'] ? 'published' : 'draft'), $this->actions('reviews', (int)$r['id'])], $m->all('sort, id DESC'));
            $this->table('Client reviews', ['Order', 'Client', 'Rating', 'Review', 'State', ''], $rows, 'reviews/edit', 'Published reviews appear in the slider. Add only what real clients wrote.');
            return;
        }
        $row = $id ? $m->find($id) : null;
        if ($id && !$row) $this->go('reviews');
        if ($a === 'delete' && $post) { $m->delete($id); $this->flash('Review deleted.'); $this->go('reviews'); }
        $fields = [['name', 'Client name', 'text'], ['detail', 'Area or project', 'text'], ['rating', 'Star rating', 'select', [5 => '★★★★★ (5)', 4 => '★★★★ (4)', 3 => '★★★ (3)', 2 => '★★ (2)', 1 => '★ (1)']],
            ['body', 'Review (the client’s own words)', 'textarea'], ['image', 'Client photo (optional)', 'image'], ['source_url', 'Link to the original review (optional)', 'url', null, 'For example the Google or Facebook review.'], ['sort', 'Order', 'number'], ['active', 'Show on website', 'check']];
        if ($post) {
            $d = Fields::clean($fields, $_POST);
            if ($d['name'] === '' || $d['body'] === '') throw new \RuntimeException('Client name and review text are required.');
            $id ? $m->update($id, $d) : $m->insert($d);
            $this->flash('Review saved.');
            $this->go('reviews');
        }
        $this->form($row ? 'Edit review' : 'New review', $fields, $row ?? ['active' => 1, 'rating' => 5], '', 'reviews');
    }
    private function texts(string $a, int $id, bool $post): void
    {
        if ($post) {
            $out = [];
            foreach (Texts::GROUPS as $list) foreach ($list as $word) {
                $v = trim((string)($_POST['w'][md5($word)] ?? ''));
                if ($v !== '' && $v !== $word) $out[$word] = mb_substr($v, 0, 200);
            }
            Settings::set('texts', json_encode($out, JSON_UNESCAPED_UNICODE));
            $this->flash('Website texts saved.');
            $this->go('texts');
        }
        $this->page('Website texts', View::make('admin/texts', ['saved' => json_decode(setting('texts'), true) ?: []]));
    }

    /* ---------- menus, header and footer ---------- */
    private function menus(string $a, int $id, bool $post): void
    {
        $m = Model::of('menus');
        if ($a === 'index') $this->go('header');
        if ($a === 'reorder' && $post) {
            foreach (array_values((array)($_POST['ids'] ?? [])) as $n => $x) $m->update((int)$x, ['sort' => ($n + 1) * 10]);
            header('Content-Type: application/json');
            echo json_encode(['ok' => true]);
            return;
        }
        if ($a === 'toggle' && $post && ($r = $m->find($id))) { $m->update($id, ['active' => $r['active'] ? 0 : 1]); $this->go($r['location']); }
        $row = $id ? $m->find($id) : null;
        if ($a === 'delete' && $post) { Database::run('DELETE FROM menus WHERE parent_id=?', [$id]); $m->delete($id); $this->flash('Menu item deleted.'); $this->go(($row['location'] ?? '') === 'footer' ? 'footer' : 'header'); }
        $links = ['' => '— choose to fill the link —'];
        foreach (Model::of('pages')->all('id') as $p) $links[$p['slug'] === 'home' ? '/' : $p['slug']] = 'Page: ' . $p['title'];
        foreach (Model::of('services')->all('sort') as $s) $links['services/' . $s['slug']] = 'Service: ' . $s['title'];
        $fields = [['location', 'Menu', 'select', ['header' => 'Main menu', 'footer' => 'Footer quick links']], ['label', 'Label', 'text'], ['pick', 'Quick pick', 'select', $links],
            ['url', 'Link', 'url', null, 'A page slug, #anchor or full https:// address.'], ['type', 'Type', 'select', ['link' => 'Normal link', 'services' => 'Services mega menu']],
            ['parent_id', 'Parent item (makes a dropdown)', 'select', $this->options('menus', 'label', "location='header' AND parent_id IS NULL AND type='link' AND id<>?", [$id])],
            ['icon', 'Icon for mobile menu', 'text'], ['sort', 'Order', 'number'], ['active', 'Visible', 'check']];
        if ($post) {
            $d = Fields::clean($fields, $_POST);
            unset($d['pick']);
            if ($d['label'] === '') throw new \RuntimeException('Label is required.');
            $d['parent_id'] = ($d['location'] === 'header' && $d['parent_id'] && !($id && $m->count('parent_id=?', [$id]))) ? (int)$d['parent_id'] : null;
            if (!$id && !$d['sort']) $d['sort'] = 10 + (int)Database::value('SELECT COALESCE(MAX(sort),0) FROM menus WHERE location=?', [$d['location']]);
            $id ? $m->update($id, $d) : $m->insert($d);
            $this->flash('Menu saved.');
            $this->go($d['location']);
        }
        $this->form($row ? 'Edit menu item' : 'New menu item', $fields, $row ?? ['active' => 1], '', 'header');
    }

    private function header(string $a, int $id, bool $post): void { $this->area('header', $post); }
    private function footer(string $a, int $id, bool $post): void { $this->area('footer', $post); }
    private function area(string $location, bool $post): void
    {
        $fields = $location === 'header'
            ? [['logo', 'Logo', 'image'], ['header_note', 'Small note next to the button', 'text'], ['header_button', 'Button label', 'text'], ['header_button_link', 'Button link', 'url', null, 'Empty calls your phone number.']]
            : [['logo_full', 'Footer logo', 'image'], ['footer_about', 'About text', 'textarea'], ['footer_links_title', 'Links heading', 'text'], ['footer_services', 'Show the two service columns', 'check'],
               ['footer_services_title', 'Services column 1 heading', 'text'], ['footer_more_title', 'Services column 2 heading', 'text'], ['copyright', 'Copyright line', 'text', null, '{year}, {site} and {uen} are filled in automatically.'],
               ['facebook', 'Facebook URL', 'url', null, 'Keep # until you have the address. Empty hides the icon.'], ['youtube', 'YouTube URL', 'url'], ['linkedin', 'LinkedIn URL', 'url'], ['instagram', 'Instagram URL', 'url']];
        if ($post) {
            if (!Auth::can('settings')) $this->deny();
            foreach (Fields::clean($fields, $_POST) as $k => $v) Settings::set($k, (string)$v);
            $this->flash(ucfirst($location) . ' saved.');
            $this->go($location);
        }
        $items = [];
        foreach (Model::of('menus')->all('sort,id', 'location=?', [$location]) as $r) $items[(int)$r['parent_id']][] = $r;
        $links = ['' => 'Custom link'];
        foreach (Model::of('pages')->all('id') as $p) $links[$p['slug'] === 'home' ? '/' : $p['slug']] = 'Page: ' . $p['title'];
        foreach (Model::of('services')->all('sort') as $v) $links['services/' . $v['slug']] = 'Service: ' . $v['title'];
        $values = Settings::all() + ['footer_services' => '1', 'footer_services_title' => 'Our Services', 'footer_more_title' => 'More Services'];
        $this->page($location === 'header' ? 'Header' : 'Footer', View::make('admin/area', compact('location', 'items', 'links', 'fields', 'values')));
    }

    /* ---------- media ---------- */
    private function media(string $a, int $id, bool $post): void
    {
        $m = Model::of('media');
        if ($a === 'list') {
            header('Content-Type: application/json');
            echo json_encode(array_map(fn($r) => ['path' => $r['path'], 'url' => url($r['path'])], $m->all('id DESC')));
            return;
        }
        if ($a === 'upload' && $post) {
            $done = 0;
            $errors = [];
            foreach ((array)($_FILES['files']['name'] ?? []) as $i => $name) {
                try { Upload::image(array_combine(['name', 'tmp_name', 'error', 'size'], array_map(fn($k) => $_FILES['files'][$k][$i], ['name', 'tmp_name', 'error', 'size']))); $done++; }
                catch (\RuntimeException $e) { $errors[] = "$name: " . $e->getMessage(); }
            }
            if (isset($_POST['ajax'])) { header('Content-Type: application/json'); echo json_encode(['done' => $done, 'errors' => $errors]); return; }
            if ($done) $this->flash("$done image(s) uploaded.");
            foreach ($errors as $x) $this->flash($x, 'danger');
            $this->go('media');
        }
        if ($a === 'delete' && $post) {
            if (!Auth::can('media')) $this->deny();
            $r = $m->find($id);
            if ($r) {
                // only files under uploads/ are removed from disk
                if (str_starts_with($r['path'], 'uploads/')) @unlink(ROOT . '/uploads/' . basename($r['path']));
                $m->delete($id);
                $this->flash('Image deleted.');
            }
            $this->go('media');
        }
        $this->page('Media library', View::make('admin/media', ['items' => $m->all('id DESC'), 'canDelete' => Auth::can('media')]));
    }

    /* ---------- enquiries ---------- */
    private function enquiries(string $a, int $id, bool $post): void
    {
        $m = Model::of('enquiries');
        if ($a === 'export') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="enquiries.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Name', 'Phone', 'Email', 'Message', 'Status', 'Note'], ',', '"', '');
            // prefix cells that a spreadsheet would run as a formula
            $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
            foreach ($m->all('id DESC') as $r) fputcsv($out, array_map($safe, [$r['created_at'], $r['name'], $r['phone'], $r['email'], $r['message'], $r['status'], $r['note']]), ',', '"', '');
            return;
        }
        if ($a === 'count') { header('Content-Type: application/json'); echo json_encode(['new' => $m->count("status='new'")]); return; }
        if ($a === 'status' && $post && in_array($_POST['status'] ?? '', ['new', 'read', 'done', 'spam'], true)) {
            $m->update($id, ['status' => $_POST['status']]);
            $this->go('enquiries');
        }
        if ($a === 'index') {
            $filter = in_array($_GET['status'] ?? '', ['new', 'read', 'done', 'spam'], true) ? $_GET['status'] : '';
            $rows = $filter ? $m->all('id DESC', 'status=?', [$filter]) : $m->all('id DESC', "status<>'spam'");
            $counts = array_column(Database::all('SELECT status, COUNT(*) n FROM enquiries GROUP BY status'), 'n', 'status');
            $this->page('Enquiries', View::make('admin/enquiries', compact('rows', 'counts', 'filter')));
            return;
        }
        $r = $m->find($id);
        if (!$r) $this->go('enquiries');
        if ($a === 'delete' && $post) { $m->delete($id); $this->flash('Enquiry deleted.'); $this->go('enquiries'); }
        $fields = [['status', 'Status', 'select', ['new' => 'New', 'read' => 'Read', 'done' => 'Done', 'spam' => 'Spam']], ['note', 'Internal note', 'textarea']];
        if ($post) { $m->update($id, Fields::clean($fields, $_POST)); $this->flash('Saved.'); $this->go('enquiries'); }
        if ($r['status'] === 'new') { $m->update($id, ['status' => 'read']); $r['status'] = 'read'; }
        $info = '<div class="card card-body mb-3"><h2 class="h5">' . e($r['name']) . '</h2><p class="mb-1"><a href="tel:' . e(preg_replace('/[^+0-9]/', '', $r['phone'])) . '">' . e($r['phone']) . '</a> · <a href="mailto:' . e($r['email']) . '">' . e($r['email']) . '</a></p><p class="text-muted small">' . e($r['created_at']) . ' · from ' . e($r['page']) . '</p><p class="mb-0">' . nl2br(e($r['message'])) . '</p></div>';
        $this->page('Enquiry', $info . View::make('admin/form', ['fields' => $fields, 'values' => $r, 'extra' => '', 'back' => 'enquiries']));
    }

    /* ---------- settings and redirects ---------- */
    public static function settingFields(): array
    {
        return [
            'general' => ['General', [['site_name', 'Company name', 'text'], ['site_short', 'Short name (used in page titles)', 'text'], ['uen', 'UEN / registration number', 'text'], ['favicon', 'Favicon', 'image'],
                ['color_primary', 'Brand colour', 'color'], ['color_light', 'Brand colour (light)', 'color'], ['maintenance', 'Maintenance mode (visitors see “Back soon”)', 'check']]],
            'contact' => ['Contact', [['phone', 'Phone', 'text'], ['whatsapp', 'WhatsApp number', 'text', null, 'With country code, e.g. 6590976921'], ['email', 'Email', 'text'], ['address', 'Address', 'textarea'], ['map_query', 'Map search text', 'text'],
                ['hours', 'Business hours', 'lines', null, 'One per line as Days|Time'], ['open_hour', 'Opening hour (0–23, Singapore)', 'number'], ['close_hour', 'Closing hour (0–23)', 'number'],
                ['card_badge', 'Badge on service cards', 'text']]],
            'email' => ['Email', [['notify_email', 'Send new enquiries to', 'text', null, 'Empty = enquiries are only saved in the admin panel.'], ['smtp_host', 'SMTP server', 'text', null, 'Gmail: smtp.gmail.com. Empty uses the server mail() function (does not work on XAMPP).'],
                ['smtp_port', 'SMTP port', 'number'], ['smtp_secure', 'Encryption', 'select', ['tls' => 'TLS (port 587)', 'ssl' => 'SSL (port 465)', 'none' => 'None']], ['smtp_user', 'SMTP username', 'text'],
                ['smtp_pass', 'SMTP password', 'password', null, 'Gmail needs an App Password. Leave empty to keep the saved one.'], ['mail_from', 'From address', 'text', null, 'Empty uses the SMTP username.']]],
            'blocks' => ['Shared blocks', [['form_kicker', 'Form: small label', 'text'], ['form_title', 'Form: heading', 'text'], ['form_text', 'Form: text', 'textarea'], ['form_button', 'Form: button', 'text'],
                ['coverage_title', 'Coverage: heading', 'text'], ['coverage_text', 'Coverage: text', 'textarea'], ['coverage_areas', 'Coverage areas', 'lines'], ['post_help', 'Blog: “How we help” text', 'textarea']]],
            'service_page' => ['Service page', [['svc_items_title', 'Tabs: heading', 'text', null, '{service} is replaced by the service name. *stars* highlight.'], ['svc_pricing_title', 'Pricing: heading', 'text'],
                ['svc_why_title', 'Why us: heading', 'text'], ['svc_why', 'Why us: cards', 'lines', null, 'One per line as icon|Title|Text. Empty hides the block.'], ['svc_process_title', 'Process: heading', 'text'], ['svc_steps', 'Process: steps', 'lines', null, 'One per line as icon|Title|Text. Empty hides the block.'],
                ['svc_gallery_title', 'Gallery: heading', 'text'], ['svc_faq_title', 'FAQ: heading', 'text'], ['svc_other_title', 'Other services: heading', 'text'], ['post_related_title', 'Blog post: related heading', 'text']]],
        ];
    }
    private static function seoFields(): array
    {
        return [['seo_description', 'Default meta description', 'textarea'], ['seo_separator', 'Title separator', 'text'], ['og_image', 'Default social share image', 'image'], ['seo_index', 'Allow search engines to index the website', 'check'],
            ['google_verification', 'Google Search Console code', 'text'], ['ga_id', 'Google Analytics ID (G-XXXX)', 'text'], ['robots_extra', 'Extra robots.txt lines', 'textarea']];
    }
    private function settings(string $a, int $id, bool $post): void
    {
        $groups = self::settingFields();
        $tab = isset($groups[$a]) ? $a : 'general';
        if ($post && $tab === 'email' && isset($_POST['test'])) {
            try { Mailer::send(setting('notify_email'), 'Test email from your website', 'Email is working.'); Settings::set('mail_last_error', ''); $this->flash('Test email sent to ' . setting('notify_email')); }
            catch (\Throwable $e) { $this->flash($e->getMessage(), 'danger'); }
            $this->go('settings/email');
        }
        if ($post) {
            foreach (Fields::clean($groups[$tab][1], $_POST) as $k => $v) {
                if ($k === 'smtp_pass' && $v === '') continue;
                Settings::set($k, (string)$v);
            }
            $this->flash('Settings saved.');
            $this->go("settings/$tab");
        }
        $nav = '<ul class="nav nav-pills mb-3">';
        foreach ($groups as $k => [$label]) $nav .= '<li class="nav-item"><a class="nav-link' . ($k === $tab ? ' active' : '') . '" href="' . e(url("admin/settings/$k")) . '">' . $label . '</a></li>';
        $values = Settings::all() + ['smtp_port' => '587', 'smtp_secure' => 'tls'];
        unset($values['smtp_pass']);
        $extra = '';
        if ($tab === 'email') {
            if (setting('mail_last_error') !== '') $nav .= '</ul><ul class="list-unstyled"><li class="alert alert-warning">Last email error: ' . e(setting('mail_last_error')) . '</li>';
            $extra = '<div class="mt-3"><button class="btn btn-outline-primary" name="test" value="1"><i class="bi bi-send"></i> Send test email (save first)</button></div>';
        }
        $this->page('Website settings', $nav . '</ul>' . View::make('admin/form', ['fields' => $groups[$tab][1], 'values' => $values, 'extra' => $extra, 'back' => '']));
    }
    /* ---------- SEO manager ---------- */
    private const SEO_TABLES = ['page' => ['pages', 'Page', ''], 'service' => ['services', 'Service', 'services/'], 'post' => ['posts', 'Blog post', 'blog/']];
    private function seoRows(): array
    {
        $out = [];
        $site = setting('site_short', setting('site_name'));
        foreach (self::SEO_TABLES as $type => [$table, $label, $prefix]) foreach (Model::of($table)->all('id') as $r) {
            $title = trim((string)$r['meta_title']) ?: $r['title'];
            $fallback = $type === 'post' ? ($r['excerpt'] ?: $r['intro']) : ($type === 'service' ? ($r['overview'] ?: $r['tagline']) : '');
            $desc = trim((string)$r['meta_description']);
            $issues = [];
            $len = mb_strlen($title);
            if ($len < 4 || $len > 60) $issues[] = $len > 60 ? 'Title too long' : 'Title too short';
            if ($desc === '') $issues[] = 'No own description';
            elseif (mb_strlen($desc) < 50) $issues[] = 'Description too short';
            elseif (mb_strlen($desc) > 160) $issues[] = 'Description too long';
            if ($r['noindex']) $issues[] = 'Hidden from search';
            $out[] = ['type' => $type, 'label' => $label, 'id' => (int)$r['id'], 'name' => $r['title'], 'path' => $type === 'page' && $r['slug'] === 'home' ? '' : $prefix . $r['slug'],
                'meta_title' => (string)$r['meta_title'], 'meta_description' => (string)$r['meta_description'], 'noindex' => (int)$r['noindex'],
                'auto_title' => $r['title'], 'auto_description' => mb_substr(tokens(strip_tags((string)$fallback) ?: setting('seo_description')), 0, 160), 'site' => $site, 'issues' => $issues];
        }
        return $out;
    }
    private function seo(string $a, int $id, bool $post): void
    {
        $tab = in_array($a, ['general', 'code'], true) ? $a : 'index';
        if ($tab === 'code' && !Auth::can('code')) $this->deny();
        $codeFields = [['code_head', 'Header code (inside <head>)', 'code', null, 'Meta verification tags, Google Tag Manager, Analytics, custom CSS.'], ['code_body', 'Body code (right after <body>)', 'code', null, 'For example the Tag Manager <noscript> part.'],
            ['code_footer', 'Footer code (before </body>)', 'code', null, 'Chat widgets, pixels and other scripts.']];
        if ($post) {
            if ($tab === 'index') {
                foreach (self::SEO_TABLES as $type => [$table]) foreach ((array)($_POST['seo'][$type] ?? []) as $rid => $v) {
                    Model::of($table)->update((int)$rid, ['meta_title' => mb_substr(trim((string)($v['title'] ?? '')), 0, 190), 'meta_description' => mb_substr(trim((string)($v['description'] ?? '')), 0, 320), 'noindex' => empty($v['noindex']) ? 0 : 1]);
                }
            } else foreach (Fields::clean($tab === 'code' ? $codeFields : self::seoFields(), $_POST) as $k => $v) Settings::set($k, (string)$v);
            $this->flash('SEO settings saved.');
            $this->go($tab === 'index' ? 'seo' : "seo/$tab");
        }
        $body = match ($tab) {
            'general' => View::make('admin/form', ['fields' => self::seoFields(), 'values' => Settings::all(), 'extra' => '', 'back' => '']),
            'code' => '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> This code runs on every public page. Paste only code from services you trust. It is not added to the admin panel.</div>' . View::make('admin/form', ['fields' => $codeFields, 'values' => Settings::all(), 'extra' => '', 'back' => '']),
            default => View::make('admin/seo', ['rows' => $this->seoRows()]),
        };
        $this->page('SEO manager', View::make('admin/seo_tabs', ['tab' => $tab]) . $body);
    }

    private function redirects(string $a, int $id, bool $post): void
    {
        $m = Model::of('redirects');
        $fields = [['from_path', 'Old path', 'text', null, 'Without the domain, e.g. old-page'], ['to_path', 'New path or URL', 'url']];
        if ($a === 'index') {
            $rows = array_map(fn($r) => ['<code>/' . e($r['from_path']) . '</code>', '<code>' . e($r['to_path']) . '</code>', (int)$r['hits'], $this->actions('redirects', (int)$r['id'])], $m->all('id DESC'));
            $this->table('Redirects (301)', ['From', 'To', 'Hits', ''], $rows, 'redirects/edit', 'Added automatically when you change a slug. <a href="' . e(url('sitemap.xml')) . '" target="_blank">sitemap.xml</a> · <a href="' . e(url('robots.txt')) . '" target="_blank">robots.txt</a>');
            return;
        }
        if ($a === 'delete' && $post) { $m->delete($id); $this->go('redirects'); }
        if ($post) {
            $d = Fields::clean($fields, $_POST);
            $d['from_path'] = ltrim($d['from_path'], '/');
            if ($d['from_path'] === '' || str_starts_with($d['from_path'], 'admin') || ltrim($d['to_path'], '/') === $d['from_path']) throw new \RuntimeException('Enter two different paths. Admin paths cannot be redirected.');
            $id ? $m->update($id, $d) : $m->insert($d);
            $this->flash('Redirect saved.');
            $this->go('redirects');
        }
        $this->form('Redirect', $fields, ($id ? $m->find($id) : null) ?? [], '', 'redirects');
    }

    /* ---------- users and roles ---------- */
    /** A non super admin may only hand out rights that they hold themselves. */
    private function mayGrant(array $role): bool
    {
        if (Auth::user()['is_super']) return true;
        if ($role['is_super']) return false;
        foreach (json_decode($role['permissions'] ?: '[]', true) ?: [] as $p) if (!Auth::can($p)) return false;
        return true;
    }
    private function users(string $a, int $id, bool $post): void
    {
        $m = Model::of('users');
        $roles = Model::of('roles');
        if ($a === 'index') {
            $names = array_column($roles->all(), 'name', 'id');
            $rows = array_map(fn($r) => [e($r['name']), e($r['email']), e($names[$r['role_id']] ?? ''), $r['active'] ? 'Active' : 'Disabled', e($r['last_login'] ?? 'Never'),
                $this->mayGrant($roles->find((int)$r['role_id'])) ? $this->actions('users', (int)$r['id'], null, (int)$r['id'] !== (int)Auth::user()['id']) : ''], $m->all('id'));
            $this->table('Users', ['Name', 'Email', 'Role', 'State', 'Last login', ''], $rows, 'users/edit');
            return;
        }
        $row = $id ? $m->find($id) : null;
        if ($id && !$row) $this->go('users');
        if ($row && !$this->mayGrant($roles->find((int)$row['role_id']))) $this->deny();
        $self = $row && (int)$row['id'] === (int)Auth::user()['id'];
        if ($a === 'delete' && $post) {
            if ($self) throw new \RuntimeException('You cannot delete your own account.');
            Database::run('UPDATE posts SET author_id=NULL WHERE author_id=?', [$id]);
            $m->delete($id);
            $this->flash('User deleted.');
            $this->go('users');
        }
        $roleOptions = [];
        foreach ($roles->all('id') as $r) if ($this->mayGrant($r)) $roleOptions[$r['id']] = $r['name'];
        $fields = [['name', 'Name', 'text'], ['email', 'Email (login)', 'text'], ['role_id', 'Role', 'select', $roleOptions], ['password', 'Password', 'password', null, $row ? 'Leave empty to keep it.' : 'At least 10 characters.'], ['active', 'Active', 'check']];
        if ($post) {
            $d = Fields::clean($fields, $_POST);
            if ($d['name'] === '' || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) throw new \RuntimeException('A name and a valid email are required.');
            if ($self) { $d['role_id'] = $row['role_id']; $d['active'] = 1; }
            if ($d['password'] !== '') $d['password'] = $this->password((string)$_POST['password']);
            elseif ($row) unset($d['password']);
            else throw new \RuntimeException('Password is required for a new user.');
            if ($row) { $m->update($id, $d); if ($self && isset($d['password'])) Auth::login(['id' => $id, 'password' => $d['password']]); }
            else $m->insert($d);
            $this->flash('User saved.');
            $this->go('users');
        }
        $values = $row ?? ['active' => 1];
        unset($values['password']);
        $this->form($row ? 'Edit user' : 'New user', $fields, $values, '', 'users');
    }
    private function roles(string $a, int $id, bool $post): void
    {
        $m = Model::of('roles');
        if ($a === 'index') {
            $rows = array_map(fn($r) => [e($r['name']), $r['is_super'] ? 'Everything' : e(implode(', ', json_decode($r['permissions'] ?: '[]', true) ?: [])), Model::of('users')->count('role_id=?', [$r['id']]),
                (!$r['is_super'] && $this->mayGrant($r)) ? $this->actions('roles', (int)$r['id']) : ''], $m->all('id'));
            $this->table('Roles', ['Role', 'Permissions', 'Users', ''], $rows, 'roles/edit');
            return;
        }
        $row = $id ? $m->find($id) : null;
        if ($row && ($row['is_super'] || !$this->mayGrant($row) || (!Auth::user()['is_super'] && (int)Auth::user()['role_id'] === $id))) $this->deny();
        if ($a === 'delete' && $post) {
            if (Model::of('users')->count('role_id=?', [$id])) throw new \RuntimeException('Move the users to another role first.');
            $m->delete($id);
            $this->flash('Role deleted.');
            $this->go('roles');
        }
        if ($post) {
            $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 60);
            if ($name === '') throw new \RuntimeException('Name is required.');
            $perms = array_values(array_filter(array_keys(Auth::PERMISSIONS), fn($p) => !empty($_POST['perm'][$p]) && Auth::can($p)));
            $d = ['name' => $name, 'permissions' => json_encode($perms)];
            $row ? $m->update($id, $d) : $m->insert($d);
            $this->flash('Role saved.');
            $this->go('roles');
        }
        $has = json_decode($row['permissions'] ?? '[]', true) ?: [];
        $fields = [['name', 'Role name', 'text']];
        $values = ['name' => $row['name'] ?? ''];
        foreach (Auth::PERMISSIONS as $k => $label) if (Auth::can($k)) { $fields[] = ["perm[$k]", $label, 'check']; $values["perm[$k]"] = in_array($k, $has, true); }
        $this->form($row ? 'Edit role' : 'New role', $fields, $values, '', 'roles');
    }
}
