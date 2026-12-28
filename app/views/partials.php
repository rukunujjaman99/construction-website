<?php
function sec_open(array $d, string $extra = ''): string {
    $id = preg_replace('/[^a-z0-9_-]/i', '', $d['anchor'] ?? '');
    return '<section class="sec-' . (($d['style'] ?? 'a') === 'b' ? 'b' : 'a') . $extra . '"' . ($id ? " id=\"$id\"" : '') . '><div class="container">';
}
function sec_head(array $d): string {
    if (empty($d['title']) && empty($d['kicker'])) return '';
    return '<div class="sec-head reveal">' . (empty($d['kicker']) ? '' : '<div class="kicker">' . e($d['kicker']) . '</div>') . '<h2>' . hl($d['title'] ?? '') . '</h2>' . (empty($d['text']) ? '' : '<p>' . e(tokens($d['text'])) . '</p>') . '</div>';
}
function bi(?string $n): string { return '<i class="bi bi-' . e(preg_replace('/[^a-z0-9-]/', '', (string)$n)) . '"></i>'; }
function arrow(string $d): string { return '<button type="button" class="arw ' . $d . '" aria-label="' . ($d === 'prev' ? 'Previous' : 'Next') . '"><i class="bi bi-chevron-' . ($d === 'prev' ? 'left' : 'right') . '"></i></button>'; }
function buttons(array $list, string $size = ''): string {
    $o = '';
    foreach ($list as $b) $o .= '<a class="btn btn-' . (($b['style'] ?? '') === 'ghost' ? 'ghost' : 'gold') . $size . ' me-2 mb-2" href="' . e(url(tokens($b['url'] ?? ''))) . '">' . (empty($b['icon']) ? '' : bi($b['icon']) . ' ') . e($b['label'] ?? '') . '</a>';
    return $o;
}
function photo_card(array $p, bool $wide = false): string {
    return '<button type="button" class="ph-card' . ($wide ? ' w-100' : '') . '">' . img_tag($p['image'] ?? '', $p['title'] ?? '') . '<span><b>' . e($p['title'] ?? '') . '</b>' . (empty($p['text']) ? '' : '<small>' . e($p['text']) . '</small>') . '</span></button>';
}
