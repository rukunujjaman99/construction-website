<?php
use App\Core\{Auth, Csrf, Model};
$u = Auth::user();
$content = Auth::can('services') || Auth::can('posts_all');
$design = Auth::can('menus') || Auth::can('settings');
$groups = [
  '' => [['dashboard', 'speedometer2', 'Dashboard', true], ['enquiries', 'envelope', 'Enquiries', Auth::can('enquiries')]],
  'Content' => [['pages', 'file-earmark-richtext', 'Pages', Auth::can('pages')], ['services', 'tools', 'Services', Auth::can('services')], ['posts', 'journal-text', 'Blog posts', Auth::can('posts') || Auth::can('posts_all')],
    ['reviews', 'star', 'Client reviews', Auth::can('reviews')], ['categories', 'tags', 'Categories', $content], ['media', 'images', 'Media', Auth::can('media')]],
  'Layout' => [['header', 'window', 'Header & menu', $design], ['footer', 'window-dock', 'Footer & menu', $design]],
  'Marketing' => [['seo', 'graph-up-arrow', 'SEO manager', Auth::can('seo')], ['redirects', 'signpost-2', 'Redirects', Auth::can('seo')]],
  'System' => [['settings', 'gear', 'Settings', Auth::can('settings')], ['texts', 'fonts', 'Website texts', Auth::can('settings')], ['users', 'people', 'Users', Auth::can('users')], ['roles', 'shield-lock', 'Roles', Auth::can('roles')]],
];
$rel = trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(url('admin'))), '/');
$current = explode('/', $rel)[0] ?: 'dashboard';
if ($current === 'menus') $current = 'header';
$new = Auth::can('enquiries') ? Model::of('enquiries')->count("status='new'") : 0;
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title><?= e($title) ?> · Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?= e(asset('assets/css/admin.css')) ?>" rel="stylesheet"></head>
<body data-base="<?= e(url('')) ?>" data-token="<?= e(Csrf::token()) ?>"<?= Auth::can('enquiries') ? ' data-poll="' . (int)$new . '"' : '' ?>>
<header class="top"><button class="btn btn-sm btn-outline-light d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#side" aria-label="Menu"><i class="bi bi-list"></i></button>
<b class="me-auto text-truncate"><?= e(setting('site_short', 'Website')) ?></b>
<?php if ($u): ?>
<?php if (Auth::can('enquiries')): ?><a class="btn btn-sm btn-outline-light position-relative" href="<?= e(url('admin/enquiries')) ?>" aria-label="Enquiries"><i class="bi bi-bell"></i><span class="badge rounded-pill text-bg-danger new-count"<?= $new ? '' : ' hidden' ?>><?= $new ?></span></a><?php endif ?>
<a class="btn btn-sm btn-outline-light" href="<?= e(url('')) ?>" target="_blank" aria-label="View site"><i class="bi bi-box-arrow-up-right"></i><span class="d-none d-sm-inline"> View site</span></a>
<a class="btn btn-sm btn-outline-light" href="<?= e(url('admin/profile')) ?>" title="<?= e($u['role_name']) ?>" aria-label="My profile"><i class="bi bi-person-circle"></i><span class="d-none d-sm-inline"> <?= e($u['name']) ?></span></a>
<form method="post" action="<?= e(url('admin/logout')) ?>"><?= Csrf::field() ?><button class="btn btn-sm btn-warning" aria-label="Sign out"><i class="bi bi-power"></i><span class="d-none d-sm-inline"> Sign out</span></button></form><?php endif ?></header>
<div class="shell">
<aside class="offcanvas-lg offcanvas-start side" tabindex="-1" id="side"><div class="offcanvas-header"><b>Menu</b><button class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#side" aria-label="Close"></button></div>
<nav class="offcanvas-body flex-column p-2"><?php foreach ($groups as $group => $items): $items = array_filter($items, fn($i) => $i[3]); if (!$items) continue; ?>
<?php if ($group): ?><div class="side-h"><?= $group ?></div><?php endif ?>
<?php foreach ($items as [$k, $i, $label]): ?><a class="<?= $current === $k ? 'on' : '' ?>" href="<?= e(url("admin/$k")) ?>"><i class="bi bi-<?= $i ?>"></i> <?= e($label) ?><?php if ($k === 'enquiries'): ?><span class="badge text-bg-danger ms-auto new-count"<?= $new ? '' : ' hidden' ?>><?= $new ?></span><?php endif ?></a><?php endforeach ?>
<?php endforeach ?></nav></aside>
<main class="content"><h1 class="h4 mb-3"><?= e($title) ?></h1>
<?php foreach ($_SESSION['flash'] ?? [] as [$type, $msg]): ?><div class="alert alert-<?= e($type) ?> alert-dismissible<?= $type === 'success' ? ' auto-hide' : '' ?>" role="alert"><i class="bi bi-<?= $type === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i> <?= e($msg) ?><button class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endforeach; unset($_SESSION['flash']); ?>
<?= $body ?></main></div>
<div class="toast-box" id="toasts" role="status"></div>
<div class="modal fade" id="mediaModal" tabindex="-1"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h5">Choose an image</h2><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><input type="file" class="form-control mb-1" id="quickUpload" accept="image/jpeg,image/png,image/webp,image/gif" multiple><div class="small text-danger mb-2" id="uploadError" role="status"></div><div class="media-grid" id="mediaGrid"></div></div></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="<?= e(asset('assets/js/admin.js')) ?>"></script></body></html>
