<header class="hero" style="--img:url('<?= e(url($d['image'] ?? '')) ?>')"><div class="container"><div class="text-center mx-auto" style="max-width:860px">
<?php if (!empty($d['kicker'])): ?><span class="pill eyebrow"><?= e($d['kicker']) ?></span><?php endif ?>
<h1 class="mt-3"><?= hl($d['title'] ?? '') ?></h1><p><?= e(tokens($d['text'] ?? '')) ?></p><?= buttons($d['buttons'] ?? []) ?>
<?php if (!empty($d['stats'])): ?><div class="row g-3 mt-3 stat justify-content-center"><?php foreach ($d['stats'] as $s): ?><div class="col-4"><b><?= e($s['value']) ?></b><span class="small muted"><?= e($s['label']) ?></span></div><?php endforeach ?></div><?php endif ?>
</div></div></header>
