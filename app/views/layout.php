<?php
use App\Core\View;
use App\Models\Content;
$services = Content::services();
$menu = Content::menu('header');
$footer = Content::menu('footer');
$isActive = fn(array $m) => ($m['type'] === 'services' && $current === 'services') || trim((string)$m['url'], '/') === $current;
$logo = '<img class="logo" src="' . e(url(setting('logo'))) . '" alt="' . e(setting('site_name')) . '">';
$socials = [];
foreach (['facebook' => 'Facebook', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram'] as $k => $label)
    if (setting($k)) $socials[] = [$k, $label, url(setting($k))];
if (wa_number()) $socials[] = ['whatsapp', 'WhatsApp', wa_link()];
$menuLinks = function (array $s): array {
    return array_map(function ($l) use ($s) {
        [$label, $anchor] = array_pad(explode('|', $l, 2), 2, '');
        return [trim($label), "services/{$s['slug']}" . (trim($anchor) !== '' ? '#' . trim($anchor) : '')];
    }, lines($s['menu_links']));
};
?><!doctype html>
<html lang="en" data-bs-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?= $seo->tags() ?>
<?php if (setting('favicon')): ?><link rel="icon" href="<?= e(url(setting('favicon'))) ?>"><?php endif ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(asset('assets/css/style.css')) ?>" rel="stylesheet">
<style>:root{--gold:<?= e(setting('color_primary', '#f57c0f')) ?>;--gold2:<?= e(setting('color_light', '#ff9a3c')) ?>}</style>
<script>document.documentElement.classList.add('js')</script>
<?= setting('code_head') ?>
</head>
<body data-wa="<?= e(wa_number()) ?>" data-open="<?= (int)setting('open_hour', '7') ?>" data-close="<?= (int)setting('close_hour', '22') ?>">
<?= setting('code_body') ?>
<div id="progress"></div>
<nav class="navbar fixed-top"><div class="container flex-nowrap">
<a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(url('')) ?>"><?= $logo ?></a>
<ul class="n-list d-none d-lg-flex">
<?php foreach ($menu as $m): $on = $isActive($m) ? ' active' : ''; ?>
  <?php if ($m['type'] === 'services' && $services): ?>
  <li class="has-mega"><button type="button" class="n-link<?= $on ?>" id="svcBtn" aria-expanded="false" aria-controls="mega"><?= e($m['label']) ?> <i class="bi bi-chevron-down"></i></button>
  <div id="mega"><div class="m-tabs">
  <?php foreach ($services as $i => $s): ?><button type="button" class="m-tab<?= $i ? '' : ' on' ?>" data-i="<?= $i ?>"><i class="bi bi-<?= e($s['icon']) ?>"></i><span><?= e($s['title']) ?></span><i class="bi bi-chevron-right ms-auto"></i></button><?php endforeach ?>
  <a class="m-all" href="<?= e(url($m['url'] ?: 'services')) ?>"><?= e(t('View all services')) ?> <i class="bi bi-arrow-right"></i></a></div>
  <div class="m-panes"><?php foreach ($services as $i => $s): ?><div class="m-pane<?= $i ? '' : ' on' ?>" data-i="<?= $i ?>"><h6><?= e($s['menu_heading'] ?: $s['title']) ?></h6><div class="m-links"><?php if (!$menuLinks($s)): ?><a href="<?= e(url("services/{$s['slug']}")) ?>"><?= e($s['title']) ?> <?= e(t('overview')) ?></a><?php endif; foreach ($menuLinks($s) as [$l, $u]): ?><a href="<?= e(url($u)) ?>"><?= e($l) ?></a><?php endforeach ?></div></div><?php endforeach ?></div></div></li>
  <?php elseif ($m['children']): ?>
  <li class="has-drop"><button type="button" class="n-link<?= $on ?>" aria-expanded="false"><?= e($m['label']) ?> <i class="bi bi-chevron-down"></i></button><ul class="drop"><?php foreach ($m['children'] as $c): ?><li><a href="<?= e(url($c['url'])) ?>"><?= e($c['label']) ?></a></li><?php endforeach ?></ul></li>
  <?php else: ?>
  <li><a class="n-link<?= $on ?>" href="<?= e(url($m['url'])) ?>"><?= e($m['label']) ?></a></li>
  <?php endif ?>
<?php endforeach ?>
<li class="ink" aria-hidden="true"></li></ul>
<div class="d-flex align-items-center gap-3">
<?php if (setting('header_note')): ?><span class="small muted d-none d-xl-inline"><i class="pulse"></i><?= e(setting('header_note')) ?></span><?php endif ?>
<a class="btn btn-gold btn-sm d-none d-sm-inline-block" href="<?= e(setting('header_button_link') !== '' ? url(tokens(setting('header_button_link'))) : tel_link()) ?>"><?= e(setting('header_button', t('Call Us'))) ?></a>
<button class="burger d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#drawer" aria-label="Open menu"><i class="bi bi-list"></i></button></div></div></nav>

<div class="offcanvas offcanvas-end" tabindex="-1" id="drawer" aria-label="Menu"><div class="offcanvas-header"><a class="navbar-brand" href="<?= e(url('')) ?>"><?= $logo ?></a><button class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button></div>
<div class="offcanvas-body">
<?php foreach ($menu as $n => $m): $on = $isActive($m) ? ' active' : ''; $icon = '<i class="bi bi-' . e($m['icon'] ?: 'chevron-right') . '"></i>'; ?>
  <?php if (($m['type'] === 'services' && $services) || $m['children']): ?>
  <button class="d-main collapsed<?= $on ?>" data-bs-toggle="collapse" data-bs-target="#dsub<?= $n ?>"><?= $icon . e($m['label']) ?><i class="bi bi-chevron-down ms-auto"></i></button>
  <div class="collapse" id="dsub<?= $n ?>">
    <?php if ($m['type'] === 'services'): ?>
    <a class="m-all" href="<?= e(url($m['url'] ?: 'services')) ?>"><?= e(t('View all services')) ?> <i class="bi bi-arrow-right"></i></a>
    <div class="accordion accordion-flush" id="dacc<?= $n ?>"><?php foreach ($services as $i => $s): ?><div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#dm<?= $n ?>_<?= $i ?>"><i class="bi bi-<?= e($s['icon']) ?> me-3"></i><?= e($s['title']) ?></button></h3><div id="dm<?= $n ?>_<?= $i ?>" class="accordion-collapse collapse" data-bs-parent="#dacc<?= $n ?>"><div class="accordion-body p-2"><?php if (!$menuLinks($s)): ?><a href="<?= e(url("services/{$s['slug']}")) ?>"><?= e($s['title']) ?> <?= e(t('overview')) ?></a><?php endif; foreach ($menuLinks($s) as [$l, $u]): ?><a href="<?= e(url($u)) ?>"><?= e($l) ?></a><?php endforeach ?></div></div></div><?php endforeach ?></div>
    <?php else: foreach ($m['children'] as $c): ?><a class="d-main ps-5" href="<?= e(url($c['url'])) ?>"><?= e($c['label']) ?></a><?php endforeach; endif ?>
  </div>
  <?php else: ?><a class="d-main<?= $on ?>" href="<?= e(url($m['url'])) ?>"><?= $icon . e($m['label']) ?></a><?php endif ?>
<?php endforeach ?>
</div>
<div class="d-flex gap-2 p-3 border-top border-secondary-subtle"><a class="btn btn-gold flex-fill" href="<?= e(tel_link()) ?>"><i class="bi bi-telephone"></i> <?= e(t('Call')) ?></a><a class="btn btn-wa flex-fill" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> <?= e(t('WhatsApp')) ?></a></div></div>

<main>
<?= $body ?>

<?php if ($showForm) echo View::section('enquiry_form', []); ?>

<?php if ($showCoverage) echo View::section('coverage', []); ?>
</main>

<footer><div class="container"><div class="row g-4 g-lg-5">
<div class="col-12 col-md-6 col-lg-4"><a class="foot-logo" href="<?= e(url('')) ?>"><img src="<?= e(url(setting('logo_full'))) ?>" alt="<?= e(setting('site_name')) ?>"></a><p class="muted"><?= e(tokens(setting('footer_about'))) ?></p><div class="social"><?php foreach ($socials as [$k, $label, $u]): ?><a href="<?= e($u) ?>" target="_blank" rel="noopener" aria-label="<?= $label ?>" title="<?= $label ?>"><i class="bi bi-<?= $k ?>"></i></a><?php endforeach ?></div></div>
<div class="col-12 col-md-6 col-lg-2"><h6><?= e(setting('footer_links_title', 'Quick Links')) ?></h6><ul class="f-links"><?php foreach ($footer as $m): ?><li><a href="<?= e(url($m['url'])) ?>"><?= e($m['label']) ?></a></li><?php endforeach ?></ul></div>
<?php $half = (int)ceil(count($services) / 2); if (setting('footer_services', '1') === '1') foreach (array_chunk($services, max(1, $half)) as $i => $col): ?>
<div class="col-6 col-lg-3"><h6><?= e($i ? setting('footer_more_title', t('More Services')) : setting('footer_services_title', t('Our Services'))) ?></h6><ul class="f-links"><?php foreach ($col as $s): ?><li><a href="<?= e(url("services/{$s['slug']}")) ?>"><?= e($s['title']) ?></a></li><?php endforeach ?></ul></div>
<?php endforeach ?>
</div><hr class="mt-5"><p class="muted mb-0 text-center"><?= e(str_replace('{year}', date('Y'), tokens(setting('copyright')))) ?></p></div></footer>

<?php if (wa_number()): ?><a id="wa" class="fab" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('WhatsApp us')) ?>"><i class="bi bi-whatsapp"></i></a><?php endif ?>
<button id="top" class="fab" aria-label="<?= e(t('Back to top')) ?>">↑</button>
<?= View::make('modals') ?>
<script type="application/json" id="txt"><?= json_encode((object)array_combine(App\Texts::JS, array_map('t', App\Texts::JS)), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('assets/js/main.js')) ?>"></script>
<?= setting('code_footer') ?>
</body></html>
