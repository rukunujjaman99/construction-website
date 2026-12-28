<?php $items = $d['items'] ?? []; $half = max(1, (int)ceil(count($items) / 2)); $parts = array_chunk($items, $half) + [[], []];
$col = function (array $l) { foreach ($l as $i) echo '<div class="gr reveal">' . bi($i['icon']) . '<b>' . e($i['title']) . '</b></div>'; }; ?>
<?= sec_open($d) . sec_head($d) ?><div class="guar"><div><?php $col($parts[0]) ?></div><div class="seal"><i class="bi bi-award-fill"></i><b><?= e($d['seal_big'] ?? '') ?></b><span><?= e($d['seal_small'] ?? '') ?></span></div><div><?php $col($parts[1]) ?></div></div></div></section>
