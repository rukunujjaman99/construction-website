<?= sec_open($d) ?><div class="row g-4 g-lg-5 align-items-center"><div class="col-lg-5 reveal"><div class="why-img"><?= img_tag($d['image'] ?? '', strip_tags($d['title'] ?? '')) ?></div></div>
<div class="col-lg-7"><div class="kicker line"><?= e($d['kicker'] ?? '') ?></div><h2><?= hl($d['title'] ?? '') ?></h2><p class="muted"><?= e(tokens($d['text'] ?? '')) ?></p>
<?php foreach ($d['items'] ?? [] as $i): ?><div class="why reveal"><?= bi($i['icon']) ?><div><b><?= e($i['title']) ?></b><span><?= e(tokens($i['text'])) ?></span></div></div><?php endforeach ?></div></div></div></section>
