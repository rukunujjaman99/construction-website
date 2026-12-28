<?php
$areas = lines(trim($d['areas'] ?? '') !== '' ? $d['areas'] : setting('coverage_areas'));
if (!$areas) return;
$d += ['kicker' => 'Coverage', 'title' => '', 'text' => ''];
$id = preg_replace('/[^a-z0-9_-]/i', '', $d['anchor'] ?? '');
?><section class="py-5<?= ($d['style'] ?? '') === 'b' ? ' sec-b' : '' ?>"<?= $id ? " id=\"$id\"" : '' ?>><div class="container text-center"><div class="eyebrow"><?= e($d['kicker']) ?></div><h2><?= hl($d['title'] ?: setting('coverage_title')) ?></h2><p class="muted"><?= e(tokens($d['text'] ?: setting('coverage_text'))) ?></p><div class="d-flex flex-wrap gap-2 justify-content-center"><?php foreach ($areas as $a): ?><a class="pill" target="_blank" rel="noopener" href="<?= e(wa_link(t('Hi, I need a quote in') . " $a")) ?>"><?= e($a) ?></a><?php endforeach ?></div></div></section>
