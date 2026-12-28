<?php use App\Core\{Csrf, Fields}; ?>
<form method="post" class="card card-body"><?= Csrf::field() . Fields::render($fields, $values) . $extra ?>
<div class="save-bar"><button class="btn btn-primary">Save</button><?php if ($back): ?> <a class="btn btn-light" href="<?= e(url("admin/$back")) ?>">Back</a><?php endif ?></div></form>
