<header class="h-hero"><div class="container"><div class="row g-4 g-lg-5 align-items-center">
<div class="col-lg-7"><div class="kicker line"><?= e($d['kicker'] ?? '') ?></div><h1><?= hl($d['title'] ?? '') ?></h1><p class="lead-sm"><?= e(tokens($d['text'] ?? '')) ?></p>
<div class="d-flex flex-wrap gap-2 mb-3"><?php foreach ($d['pills'] ?? [] as $p): ?><span class="pill"><i class="bi bi-<?= e($p['icon']) ?> text-gold me-1"></i><?= e($p['text']) ?></span><?php endforeach ?></div>
<div class="tagline"><?= e(tokens($d['tagline'] ?? '')) ?></div>
<div class="mb-3"><?= buttons($d['buttons'] ?? [], ' btn-lg') ?></div>
<div class="h-stats"><?php foreach ($d['stats'] ?? [] as $s): ?><div><b><?= e($s['value']) ?></b><span><?= e($s['label']) ?></span></div><?php endforeach ?></div></div>
<?php $slides = $d['slides'] ?? []; if ($slides): ?>
<div class="col-lg-5"><div class="tilt"><div id="heroSlides" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="3500"><div class="carousel-indicators"><?php foreach ($slides as $i => $s): ?><button type="button" data-bs-target="#heroSlides" data-bs-slide-to="<?= $i ?>" aria-label="Photo <?= $i + 1 ?>"<?= $i ? '' : ' class="active"' ?>></button><?php endforeach ?></div>
<div class="carousel-inner"><?php foreach ($slides as $i => $s): ?><div class="carousel-item<?= $i ? '' : ' active' ?>"><?= img_tag($s['image'], $s['title'] ?? '', '', $i > 0) ?></div><?php endforeach ?></div></div>
<?php if (!empty($d['chip_title'])): ?><div class="float-chip"><i class="bi bi-shield-check"></i><div><b><?= e($d['chip_title']) ?></b><span><?= e(tokens($d['chip_text'] ?? '')) ?></span></div></div><?php endif ?></div></div>
<?php endif ?>
</div></div></header>
