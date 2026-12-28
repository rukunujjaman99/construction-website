<?php $u = 'fq' . bin2hex(random_bytes(3)); ?>
<?= sec_open($d) ?><div class="mx-auto faq-box" style="max-width:920px"><?= sec_head($d) ?>
<?php if (!empty($d['search'])): ?><input type="search" class="form-control mb-3 faq-search" placeholder="<?= e(t('Search questions...')) ?>" aria-label="<?= e(t('Search questions...')) ?>"><?php endif ?>
<div class="accordion" id="<?= $u ?>"><?php foreach ($d['items'] ?? [] as $n => $f): ?><div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#<?= $u . '_' . $n ?>"><?= e(tokens($f['q'])) ?></button></h3><div id="<?= $u . '_' . $n ?>" class="accordion-collapse collapse" data-bs-parent="#<?= $u ?>"><div class="accordion-body"><?= nl2br(e(tokens($f['a']))) ?></div></div></div><?php endforeach ?></div>
<p class="muted mt-3 faq-none" hidden><?= e(t('No matching question. WhatsApp us and ask.')) ?></p></div></div></section>
