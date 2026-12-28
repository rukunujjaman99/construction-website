<?php use App\Core\Csrf; ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Sign in · Admin</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= e(url('assets/css/admin.css')) ?>" rel="stylesheet"></head>
<body class="login"><form method="post" class="card card-body shadow"><img src="<?= e(url(setting('logo_full'))) ?>" alt="<?= e(setting('site_name')) ?>" class="mx-auto mb-3"><h1 class="h5 text-center mb-3">Admin sign in</h1>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif ?><?= Csrf::field() ?>
<label class="form-label" for="email">Email</label><input class="form-control mb-3" type="email" id="email" name="email" required autofocus autocomplete="username">
<label class="form-label" for="password">Password</label><input class="form-control mb-4" type="password" id="password" name="password" required autocomplete="current-password">
<button class="btn btn-primary w-100">Sign in</button></form></body></html>
