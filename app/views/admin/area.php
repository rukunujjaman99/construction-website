<?php
use App\Core\{Auth, Csrf, Fields};
$canMenu = Auth::can('menus');
$row = function (array $r, array $kids = []) use (&$row, $location) { ?>
<li class="menu-item<?= $r['active'] ? '' : ' off' ?>" data-id="<?= (int)$r['id'] ?>"><div class="menu-row"><span class="grip" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></span>
<span class="me-auto overflow-hidden"><b class="d-block text-truncate"><?= e($r['label']) ?></b><small class="text-muted d-block text-truncate"><?= $r['type'] === 'services' ? 'Services mega menu (fills from Services)' : e($r['url']) ?></small></span>
<button type="button" class="btn btn-sm btn-light move-up" aria-label="Move up"><i class="bi bi-arrow-up"></i></button><button type="button" class="btn btn-sm btn-light move-down" aria-label="Move down"><i class="bi bi-arrow-down"></i></button>
<form method="post" action="<?= e(url('admin/menus/toggle/' . $r['id'])) ?>"><?= Csrf::field() ?><button class="btn btn-sm btn-light" aria-label="Show or hide"><i class="bi bi-<?= $r['active'] ? 'eye' : 'eye-slash' ?>"></i></button></form>
<a class="btn btn-sm btn-light" href="<?= e(url('admin/menus/edit/' . $r['id'])) ?>" aria-label="Edit"><i class="bi bi-pencil"></i></a>
<form method="post" action="<?= e(url('admin/menus/delete/' . $r['id'])) ?>" data-confirm="Delete this menu item<?= $kids ? ' and its dropdown items' : '' ?>?"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Delete"><i class="bi bi-trash"></i></button></form></div>
<?php if ($kids): ?><ul class="menu-list sub" data-sortable="<?= e(url('admin/menus/reorder')) ?>"><?php foreach ($kids as $k) $row($k); ?></ul><?php endif ?></li>
<?php }; ?>
<div class="row g-3"><?php if ($canMenu): ?><div class="col-xl-7">
<div class="card mb-3"><div class="card-header fw-semibold"><?= $location === 'header' ? 'Header menu' : 'Footer menu (quick links)' ?> <span class="fw-normal text-muted small">— drag to reorder, saves by itself</span></div><div class="card-body"><ul class="menu-list" data-sortable="<?= e(url('admin/menus/reorder')) ?>"><?php foreach ($items[0] ?? [] as $r) $row($r, $items[(int)$r['id']] ?? []); ?></ul><?php if (empty($items[0])): ?><p class="text-muted mb-0">No items yet.</p><?php endif ?></div></div>
<form method="post" action="<?= e(url('admin/menus/edit')) ?>" class="card card-body mb-3"><?= Csrf::field() ?><div class="fw-semibold mb-2">Add menu item</div><input type="hidden" name="location" value="<?= $location ?>"><input type="hidden" name="type" value="link"><input type="hidden" name="active" value="1"><input type="hidden" name="sort" value="0">
<div class="row g-2"><div class="col-md-6"><select class="form-select" name="pick" aria-label="Choose a page"><?php foreach ($links as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t) ?></option><?php endforeach ?></select></div><div class="col-md-6"><input class="form-control" name="label" placeholder="Label" required aria-label="Label"></div>
<div class="col-md-6"><input class="form-control" name="url" placeholder="Link (page slug or https://…)" required aria-label="Link"></div>
<?php if ($location === 'header'): ?><div class="col-md-6"><select class="form-select" name="parent_id" aria-label="Place under"><option value="">Top level</option><?php foreach ($items[0] ?? [] as $r): if ($r['type'] !== 'link') continue; ?><option value="<?= (int)$r['id'] ?>">Dropdown under <?= e($r['label']) ?></option><?php endforeach ?></select></div><?php endif ?>
<div class="col-12"><button class="btn btn-success"><i class="bi bi-plus-lg"></i> Add to menu</button></div></div></form></div><?php endif ?>
<?php if (Auth::can('settings')): ?><div class="col-xl-5"><form method="post" class="card card-body"><?= Csrf::field() ?><div class="fw-semibold mb-2"><?= ucfirst($location) ?> settings</div><?= Fields::render($fields, $values) ?><div class="save-bar"><button class="btn btn-primary">Save <?= $location ?></button></div></form></div><?php endif ?></div>
