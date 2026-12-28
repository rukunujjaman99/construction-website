<?php use App\Core\Csrf; $warn = count(array_filter($rows, fn($r) => $r['issues'])); ?>
<div class="d-flex flex-wrap gap-2 mb-3"><input type="search" class="form-control card-search" style="max-width:240px" placeholder="Search..." aria-label="Search">
<select class="form-select seo-filter" style="max-width:220px" aria-label="Filter"><option value="">All (<?= count($rows) ?>)</option><option value="warn">With warnings (<?= $warn ?>)</option><option value="page">Pages</option><option value="service">Services</option><option value="post">Blog posts</option></select></div>
<form method="post"><?= Csrf::field() ?>
<?php foreach ($rows as $r): $n = "seo[{$r['type']}][{$r['id']}]"; ?>
<details class="card mb-2 search-item seo-row" data-type="<?= $r['type'] ?>" data-warn="<?= $r['issues'] ? 1 : 0 ?>"><summary class="card-body py-2 d-flex gap-2 align-items-center flex-wrap"><span class="badge text-bg-light"><?= $r['label'] ?></span><b class="me-auto"><?= e($r['name']) ?></b>
<?php if (!$r['issues']): ?><span class="badge text-bg-success">Good</span><?php else: foreach ($r['issues'] as $i): ?><span class="badge text-bg-warning"><?= e($i) ?></span><?php endforeach; endif ?></summary>
<div class="card-body border-top"><div class="row g-3"><div class="col-lg-6"><label class="form-label w-100">Meta title<input class="form-control seo-title" name="<?= $n ?>[title]" value="<?= e($r['meta_title']) ?>" placeholder="<?= e($r['auto_title']) ?>" data-count="60"></label>
<label class="form-label w-100">Meta description<textarea class="form-control seo-desc" name="<?= $n ?>[description]" rows="3" placeholder="<?= e($r['auto_description']) ?>" data-count="160"><?= e($r['meta_description']) ?></textarea></label>
<label class="form-check"><input type="checkbox" class="form-check-input" name="<?= $n ?>[noindex]" value="1"<?= $r['noindex'] ? ' checked' : '' ?>> Hide from search engines</label></div>
<div class="col-lg-6"><div class="small text-muted mb-1">Google preview</div><div class="serp" data-url="<?= e(full_url($r['path'])) ?>" data-site="<?= e($r['site']) ?>"><small></small><b></b><p></p></div></div></div></div></details>
<?php endforeach ?>
<div class="save-bar"><button class="btn btn-primary"><i class="bi bi-check-lg"></i> Save all SEO changes</button></div></form>
