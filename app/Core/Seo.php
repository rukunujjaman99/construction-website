<?php
namespace App\Core;

final class Seo
{
    private array $schema = [];
    public function __construct(
        public string $title, public string $description = '', public string $path = '',
        public string $keywords = '', public string $image = '', public bool $noindex = false, public string $type = 'website'
    ) {}

    public static function for(array $row, string $path, string $fallbackDescription = '', string $type = 'website'): self
    {
        $desc = trim((string)($row['meta_description'] ?? '')) ?: (trim(strip_tags($fallbackDescription)) ?: setting('seo_description'));
        return new self(
            trim((string)($row['meta_title'] ?? '')) ?: $row['title'], mb_substr(tokens($desc), 0, 300), $path,
            (string)($row['meta_keywords'] ?? ''), ($row['og_image'] ?? '') ?: (($row['image'] ?? '') ?: setting('og_image')),
            !empty($row['noindex']), $type
        );
    }
    public function add(array $schema): self { $this->schema[] = $schema; return $this; }
    public function breadcrumbs(array $items): self
    {
        $list = [];
        foreach ($items as $i => [$name, $path]) $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => full_url($path)];
        return $this->add(['@type' => 'BreadcrumbList', 'itemListElement' => $list]);
    }
    public function fullTitle(): string
    {
        $site = setting('site_short', setting('site_name'));
        return str_contains($this->title, $site) ? $this->title : $this->title . ' ' . setting('seo_separator', '|') . ' ' . $site;
    }
    public function tags(): string
    {
        $canon = full_url($this->path);
        $img = $this->image ? full_url($this->image) : '';
        $robots = ($this->noindex || setting('seo_index', '1') !== '1') ? 'noindex,nofollow' : 'index,follow,max-image-preview:large';
        $t = '<title>' . e($this->fullTitle()) . "</title>\n";
        $meta = ['description' => $this->description, 'keywords' => $this->keywords, 'robots' => $robots,
            'google-site-verification' => setting('google_verification'), 'twitter:card' => $img ? 'summary_large_image' : 'summary'];
        foreach ($meta as $n => $c) if ($c !== '') $t .= '<meta name="' . $n . '" content="' . e($c) . "\">\n";
        foreach (['og:title' => $this->fullTitle(), 'og:description' => $this->description, 'og:url' => $canon, 'og:type' => $this->type, 'og:site_name' => setting('site_name'), 'og:image' => $img] as $p => $c)
            if ($c !== '') $t .= '<meta property="' . $p . '" content="' . e($c) . "\">\n";
        $t .= '<link rel="canonical" href="' . e($canon) . "\">\n";
        $business = array_filter(['@type' => 'GeneralContractor', 'name' => setting('site_name'), 'url' => full_url(), 'telephone' => setting('phone'),
            'email' => setting('email'), 'address' => setting('address'), 'image' => full_url(setting('logo_full')),
            'sameAs' => array_values(array_filter(array_map(fn($k) => setting($k), ['facebook', 'youtube', 'linkedin', 'instagram']), fn($u) => str_starts_with($u, 'http')))]);
        $graph = ['@context' => 'https://schema.org', '@graph' => [$business, ...$this->schema]];
        $t .= '<script type="application/ld+json">' . json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . "</script>\n";
        if (preg_match('/^G-[A-Z0-9]{4,16}$/', $ga = setting('ga_id')))
            $t .= "<script async src=\"https://www.googletagmanager.com/gtag/js?id=$ga\"></script>\n<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','$ga')</script>\n";
        return $t;
    }
}
