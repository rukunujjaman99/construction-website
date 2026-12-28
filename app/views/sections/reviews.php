<?php
use App\Core\{Auth, Model};
$list = Model::of('reviews')->all('sort, id DESC', 'active=1');
$preview = false;
if (!$list) {
    // visitors see nothing until a real review is added; editors see how it will look
    if (!Auth::can('reviews')) return;
    $preview = true;
    $list = array_fill(0, 4, ['name' => 'Client name', 'detail' => 'Area / project', 'rating' => 5, 'body' => 'Your client’s own words appear here. Add reviews in the admin panel under “Client reviews”.', 'image' => '', 'source_url' => '']);
}
?><?= sec_open($d) . sec_head($d) ?>
<?php if ($preview): ?><div class="alert alert-warning text-center">Preview only: visitors do not see this section until you add a real review. <a class="alert-link" href="<?= e(url('admin/reviews/edit')) ?>">Add review</a></div><?php endif ?>
<div class="slider" data-auto="5000"><?= arrow('prev') ?><div class="rail r3"><?php foreach ($list as $r): $stars = max(1, min(5, (int)$r['rating'])); ?><figure class="review"><div class="stars" role="img" aria-label="<?= $stars . ' ' . e(t('out of 5')) ?>"><?= str_repeat('<i class="bi bi-star-fill"></i>', $stars) . str_repeat('<i class="bi bi-star"></i>', 5 - $stars) ?></div><blockquote><?= nl2br(e($r['body'])) ?></blockquote><figcaption><?php if ($r['image']): ?><?= img_tag($r['image'], $r['name']) ?><?php else: ?><span class="av"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span><?php endif ?><span><b><?= e($r['name']) ?></b><small><?= e($r['detail']) ?></small><?php if ($r['source_url']): ?><a href="<?= e(url($r['source_url'])) ?>" target="_blank" rel="noopener nofollow"><?= e(t('Verified review')) ?> <i class="bi bi-box-arrow-up-right"></i></a><?php endif ?></span></figcaption></figure><?php endforeach ?></div><?= arrow('next') ?><div class="dots"></div></div></div></section>
