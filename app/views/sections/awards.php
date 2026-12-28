<?php
use App\Core\Auth;
$items = array_values(array_filter($d['items'] ?? [], fn($a) => ($a['title'] ?? '') !== ''));
$preview = false;
if (!$items) {
    // visitors see nothing until a real award is added; editors see how it will look
    if (!Auth::can('pages')) return;
    $preview = true;
    $items = array_fill(0, 4, ['title' => 'Award name', 'issuer' => 'Given by', 'year' => 'Year', 'text' => 'Add your awards, certifications and memberships under Pages > Home.']);
}
?><?= sec_open($d) . sec_head($d) ?>
<?php if ($preview): ?><div class="alert alert-warning text-center">Preview only: visitors do not see this section until you add a real award. <a class="alert-link" href="<?= e(url('admin/pages')) ?>">Go to Pages</a></div><?php endif ?>
<div class="slider" data-auto="5000"><?= arrow('prev') ?><div class="rail r4"><?php foreach ($items as $a): $img = $a['image'] ?? ''; $link = ($a['link'] ?? '') ?: $img; ?><article class="award"><div class="award-pic"><?php if ($img): ?><?= img_tag($img, $a['title']) ?><?php else: ?><i class="bi bi-award"></i><?php endif ?></div><?php if (!empty($a['year'])): ?><span class="yr"><?= e($a['year']) ?></span><?php endif ?><h3><?= e($a['title']) ?></h3><?php if (!empty($a['issuer'])): ?><small><?= e($a['issuer']) ?></small><?php endif ?><?php if (!empty($a['text'])): ?><p><?= nl2br(e($a['text'])) ?></p><?php endif ?><?php if ($link && url($link) !== '#'): ?><a href="<?= e(url($link)) ?>" target="_blank" rel="noopener"><?= e(t('View certificate')) ?> <i class="bi bi-box-arrow-up-right"></i></a><?php endif ?></article><?php endforeach ?></div><?= arrow('next') ?><div class="dots"></div></div></div></section>
