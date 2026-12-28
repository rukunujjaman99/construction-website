<?php use App\Models\Content; ?>
<?= sec_open($d) . sec_head($d) ?>
<div class="tabs"><button type="button" class="pill active" data-svc="all"><?= e(t('All')) ?></button><?php foreach (Content::categories('service') as $c): ?><button type="button" class="pill" data-svc="<?= e($c['slug']) ?>"><?= e($c['name']) ?></button><?php endforeach ?></div>
<div class="row g-4"><?php foreach (Content::services() as $s): $title = $s['card_title'] ?: $s['title']; $more = lines($s['more_points']); ?>
<div class="col-md-6 col-xl-4 s-item" data-cat="<?= e($s['cat_slug']) ?>"><article class="s-card"><div class="s-img"><?= img_tag($s['image'], $title) ?><?php if (setting('card_badge')): ?><span class="badge247"><?= e(setting('card_badge')) ?></span><?php endif ?><button type="button" class="qv"><i class="bi bi-eye"></i> <?= e(t('Quick view')) ?></button></div>
<h3><?= e($title) ?></h3><ul><?php foreach (lines($s['card_points']) as $p): ?><li><?= e($p) ?></li><?php endforeach ?><?php foreach ($more as $p): ?><li class="x"><?= e($p) ?></li><?php endforeach ?></ul>
<?php if ($more): ?><button type="button" class="see" aria-expanded="false"><?= e(t('See More')) ?></button><?php endif ?>
<div class="s-btns"><a class="btn btn-ghost btn-sm" href="<?= e(url("services/{$s['slug']}")) ?>"><?= e(t('Details')) ?> <i class="bi bi-arrow-right"></i></a><a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link(t('Hi, I am interested in') . " $title")) ?>"><i class="bi bi-whatsapp"></i> <?= e(t('WhatsApp Us')) ?></a></div></article></div>
<?php endforeach ?></div>
<?php if (!empty($d['button'])): ?><div class="text-center mt-4"><a class="btn btn-gold" href="<?= e(url('services')) ?>"><?= e($d['button']) ?> <i class="bi bi-arrow-right"></i></a></div><?php endif ?>
</div></section>
