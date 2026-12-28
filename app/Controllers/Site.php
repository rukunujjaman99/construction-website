<?php
namespace App\Controllers;
use App\Core\{Csrf, Database, Mailer, Model, Seo, Settings, View};
use App\Models\Content;

final class Site
{
    public function handle(array $p): void
    {
        $path = implode('/', $p);
        if ($path === 'sitemap.xml') { $this->sitemap(); return; }
        if ($path === 'robots.txt') { $this->robots(); return; }
        if ($path === 'enquiry' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { $this->enquiry(); return; }
        if (setting('maintenance') === '1' && !\App\Core\Auth::user()) {
            http_response_code(503);
            header('Retry-After: 3600');
            echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Back soon</title><body style="font-family:sans-serif;text-align:center;padding:20vh 1rem"><h1>' . e(setting('site_name')) . '</h1><p>We are updating the website. Please check back soon.</p>';
            return;
        }
        if ($this->redirect($path)) return;

        if (count($p) === 2 && $p[0] === 'services') { $this->service($p[1]); return; }
        if (count($p) === 2 && $p[0] === 'blog') { $this->post($p[1]); return; }
        if (count($p) > 1) { $this->notFound(); return; }

        $slug = $p[0] ?? 'home';
        if ($slug === 'home' && $p) { header('Location: ' . url(''), true, 301); return; }
        $page = Model::of('pages')->first('slug=?', [$slug]);
        if (!$page || ($page['status'] !== 'published' && !\App\Core\Auth::can('pages'))) { $this->notFound(); return; }

        $sections = Content::sections((int)$page['id']);
        $body = '';
        $intro = '';
        foreach ($sections as $s) {
            $body .= View::section($s['type'], $s['data']);
            $intro = $intro ?: (string)($s['data']['text'] ?? '');
        }
        $pagePath = $slug === 'home' ? '' : $slug;
        $seo = Seo::for($page, $pagePath, $intro);
        if ($slug !== 'home') $seo->breadcrumbs([['Home', ''], [$page['title'], $pagePath]]);
        foreach ($sections as $s) if ($s['type'] === 'faq') $seo->add($this->faqSchema($s['data']['items'] ?? []));
        $this->render($seo, $body, $pagePath, (bool)$page['show_form'], $page['show_coverage'] && !in_array('coverage', array_column($sections, 'type'), true));
    }

    private function service(string $slug): void
    {
        $all = Content::services();
        $s = null;
        foreach ($all as $row) if ($row['slug'] === $slug) $s = $row;
        if (!$s) { $this->notFound(); return; }
        $seo = Seo::for($s, "services/$slug", $s['overview'] ?: $s['tagline'])
            ->breadcrumbs([['Home', ''], ['Services', 'services'], [$s['title'], "services/$slug"]])
            ->add(['@type' => 'Service', 'name' => $s['title'], 'description' => $s['tagline'], 'areaServed' => 'Singapore', 'provider' => ['@type' => 'GeneralContractor', 'name' => setting('site_name')]]);
        if ($s['faqs']) $seo->add($this->faqSchema($s['faqs']));
        $this->render($seo, View::make('service', ['s' => $s, 'all' => $all]), 'services');
    }

    private function post(string $slug): void
    {
        $post = Content::posts('p.slug=?', [$slug], 1)[0] ?? null;
        $preview = false;
        if (!$post && \App\Core\Auth::can('posts_all')) {
            $post = Database::one('SELECT p.*, NULL cat_slug, NULL cat_name, NULL author FROM posts p WHERE slug=?', [$slug]);
            $preview = true;
        }
        if (!$post) { $this->notFound(); return; }
        $list = Content::posts();
        $idx = array_search($post['id'], array_column($list, 'id'));
        $related = array_slice(array_values(array_filter($list, fn($x) => $x['id'] !== $post['id'] && $x['category_id'] === $post['category_id'])), 0, 3);
        $seo = Seo::for($post, "blog/$slug", $post['excerpt'] ?: $post['intro'], 'article')
            ->breadcrumbs([['Home', ''], ['Blog', 'blog'], [$post['title'], "blog/$slug"]])
            ->add(array_filter(['@type' => 'BlogPosting', 'headline' => $post['title'], 'datePublished' => $post['published_at'] ? date('c', strtotime($post['published_at'])) : null,
                'dateModified' => date('c', strtotime($post['updated_at'])), 'image' => $post['image'] ? full_url($post['image']) : null,
                'author' => ['@type' => 'Organization', 'name' => setting('site_name')], 'mainEntityOfPage' => full_url("blog/$slug")]));
        if ($preview) $seo->noindex = true;
        $service = null;
        foreach (Content::services() as $s) if ((int)$s['id'] === (int)$post['service_id']) $service = $s;
        $this->render($seo, View::make('post', ['post' => $post, 'related' => $related, 'service' => $service,
            'prev' => $idx === false ? null : ($list[$idx - 1] ?? null), 'next' => $idx === false ? null : ($list[$idx + 1] ?? null)]), 'blog');
    }

    private function faqSchema(array $items): array
    {
        return ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => tokens($f['q'] ?? ''), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => tokens($f['a'] ?? '')]], $items)];
    }

    private function render(Seo $seo, string $body, string $current, bool $form = true, bool $coverage = true): void
    {
        echo View::make('layout', ['seo' => $seo, 'body' => $body, 'current' => $current, 'showForm' => $form, 'showCoverage' => $coverage]);
    }

    private function notFound(): void
    {
        http_response_code(404);
        $body = '<header class="hero"><div class="container text-center"><h1>' . e(t('404')) . '</h1><p>' . e(t('We could not find that page.')) . '</p><a class="btn btn-gold" href="' . e(url('')) . '">' . e(t('Back to home')) . '</a></div></header>';
        $this->render(new Seo(t('Page not found'), '', '404', noindex: true), $body, '-', false, false);
    }

    private function redirect(string $path): bool
    {
        $key = $path . (isset($_GET['s']) ? '?s=' . $_GET['s'] : (isset($_GET['post']) ? '?post=' . $_GET['post'] : ''));
        $r = Model::of('redirects')->first('from_path=?', [mb_substr($key, 0, 190)]);
        if (!$r) return false;
        Database::run('UPDATE redirects SET hits=hits+1 WHERE id=?', [$r['id']]);
        header('Location: ' . url($r['to_path']), true, 301);
        return true;
    }

    private function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $urls = [];
        foreach (Model::of('pages')->all('id', "status='published' AND noindex=0") as $r) $urls[] = [$r['slug'] === 'home' ? '' : $r['slug'], $r['updated_at']];
        foreach (Content::services() as $r) if (!$r['noindex']) $urls[] = ['services/' . $r['slug'], $r['updated_at']];
        foreach (Content::posts('p.noindex=0', [], 5000) as $r) $urls[] = ['blog/' . $r['slug'], $r['updated_at']];
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as [$u, $d]) echo "\n<url><loc>" . e(full_url($u)) . '</loc><lastmod>' . date('Y-m-d', strtotime($d)) . '</lastmod></url>';
        echo "\n</urlset>";
    }

    private function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo setting('seo_index', '1') === '1'
            ? "User-agent: *\nDisallow: " . url('admin') . "\n" . trim(setting('robots_extra')) . "\nSitemap: " . full_url('sitemap.xml') . "\n"
            : "User-agent: *\nDisallow: /\n";
    }

    private function enquiry(): void
    {
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        $fail = function (string $m, int $code = 422, array $more = []): void { http_response_code($code); echo json_encode(['ok' => false, 'message' => $m] + $more); };
        // an expired session gets a fresh token and the browser retries by itself
        if (!Csrf::valid()) { $fail('Your session expired. Please press Send again.', 403, ['token' => Csrf::token()]); return; }
        $in = fn(string $k, int $max) => mb_substr(trim(is_string($_POST[$k] ?? null) ? $_POST[$k] : ''), 0, $max);
        [$name, $phone, $email, $msg] = [$in('Name', 100), $in('Phone', 30), $in('Email', 190), $in('Details', 3000)];
        if ($name === '' || $msg === '' || !preg_match('/^[+0-9 ().-]{8,30}$/', $phone) || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $fail('Please check your name, phone number, email and message.'); return; }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (Model::of('enquiries')->count('ip=? AND created_at > NOW() - INTERVAL 1 HOUR', [$ip]) >= 20) { $fail('Too many messages. Please WhatsApp or call us.', 429); return; }
        // a filled trap field is kept under Spam, never thrown away
        $spam = $in('hp_check', 50) !== '';
        Model::of('enquiries')->insert(['name' => $name, 'phone' => $phone, 'email' => $email, 'message' => $msg, 'page' => $in('page', 255), 'ip' => $ip, 'status' => $spam ? 'spam' : 'new']);
        echo json_encode(['ok' => true]);
        if (!$spam && setting('notify_email') !== '') {
            try {
                Mailer::send(setting('notify_email'), "New enquiry from $name", "Name: $name\nPhone: $phone\nEmail: $email\n\n$msg\n", $email);
                Settings::set('mail_last_error', '');
            } catch (\Throwable $e) {
                Settings::set('mail_last_error', date('d M Y H:i') . ' - ' . $e->getMessage());
            }
        }
    }
}
