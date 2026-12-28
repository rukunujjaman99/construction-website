<?php
$checks = lines($post['checklist']);
$body = content_html($post['body']);
$toc = [];
if ($post['intro']) $toc['over'] = t('Overview');
if ($checks) $toc['check'] = t('What to check');
if ($post['advice']) $toc['advice'] = t('Our advice');
if (preg_match_all('#<h2[^>]*\bid="([\w-]+)"[^>]*>(.*?)</h2>#s', $body, $m, PREG_SET_ORDER)) foreach ($m as $h) $toc[$h[1]] = html_entity_decode(strip_tags($h[2]));
$toc['help'] = t('How we help');
$mins = max(1, (int)ceil(str_word_count(strip_tags($post['intro'] . ' ' . $post['checklist'] . ' ' . $post['advice'] . ' ' . $post['body'])) / 200));
?>
<header class="hero" style="--img:url('<?= e(url($post['image'])) ?>')"><div class="container"><div class="text-center mx-auto" style="max-width:860px"><nav class="crumb"><a href="<?= e(url('')) ?>"><?= e(t('Home')) ?></a> / <a href="<?= e(url('blog')) ?>"><?= e(t('Blog')) ?></a></nav><h1><?= e($post['title']) ?></h1><p><i class="bi bi-calendar3"></i> <?= $post['published_at'] ? date('M j, Y', strtotime($post['published_at'])) : t('Draft preview') ?> &nbsp; <i class="bi bi-clock"></i> <?= $mins ?> <?= e(t('min read')) ?></p></div></div></header>
<section class="sec-a"><div class="container"><div class="row g-4"><aside class="col-lg-3 d-none d-lg-block"><nav class="toc" aria-label="<?= e(t('On this page')) ?>"><?php foreach ($toc as $k => $v): ?><a href="#<?= e($k) ?>"><?= e($v) ?></a><?php endforeach ?></nav></aside>
<article class="col-lg-9 article"><div class="story"><?php if ($post['image']) echo img_tag($post['image'], $post['title'], 'photo mb-4', false) ?>
<?php if ($post['intro']): ?><h2 id="over" class="mt-0"><?= e(t('Overview')) ?></h2><p><?= nl2br(e(tokens($post['intro']))) ?></p><?php endif ?>
<?php if ($checks): ?><h2 id="check"><?= e(t('What to check')) ?></h2><p><?= e(t('Tick the items as you go.')) ?></p><?php foreach ($checks as $c): ?><label class="tick"><input type="checkbox" class="form-check-input"><span><?= e($c) ?></span></label><?php endforeach ?><div class="meter"><i></i></div><?php endif ?>
<?php if ($post['advice']): ?><h2 id="advice"><?= e(t('Our advice')) ?></h2><p><?= nl2br(e(tokens($post['advice']))) ?></p><?php endif ?>
<?= $body ?>
<h2 id="help"><?= e(t('How we help')) ?></h2><p><?= e(tokens(setting('post_help'))) ?></p><?php if ($service): ?><a class="btn btn-gold me-2 mb-2" href="<?= e(url('services/' . $service['slug'])) ?>"><?= e(t('View the service')) ?></a><?php endif ?><a class="btn btn-wa mb-2" target="_blank" rel="noopener" href="<?= e(wa_link(t('Hi, I am interested in') . ' ' . $post['title'])) ?>"><i class="bi bi-whatsapp"></i> <?= e(t('WhatsApp Us')) ?></a>
<hr><div class="d-flex flex-wrap gap-2 align-items-center"><?= e(t('Share:')) ?> <button type="button" class="pill" data-share="wa"><i class="bi bi-whatsapp"></i> <?= e(t('WhatsApp')) ?></button><button type="button" class="pill" data-share="copy"><i class="bi bi-link-45deg"></i> <span><?= e(t('Copy link')) ?></span></button></div></div>
<div class="d-flex justify-content-between gap-2 mt-3"><?php if ($prev): ?><a class="btn btn-ghost" href="<?= e(url('blog/' . $prev['slug'])) ?>">← <?= e(t('Previous')) ?></a><?php else: ?><span></span><?php endif ?><?php if ($next): ?><a class="btn btn-ghost" href="<?= e(url('blog/' . $next['slug'])) ?>"><?= e(t('Next')) ?> →</a><?php endif ?></div></article></div></div></section>
<?php if ($related): ?><section class="sec-b"><div class="container"><?= sec_head(['kicker' => t('Keep reading'), 'title' => setting('post_related_title')]) ?><div class="row g-4"><?php foreach ($related as $r): ?><div class="col-md-4 reveal"><a class="s-card text-reset" href="<?= e(url('blog/' . $r['slug'])) ?>"><div class="s-img"><?= img_tag($r['image'], $r['title']) ?></div><div class="p-3"><b><?= e($r['title']) ?></b></div></a></div><?php endforeach ?></div></div></section><?php endif ?>
