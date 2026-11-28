<?php
/** @var \App\Core\SessionAuth $auth @var \App\Core\Session $session @var \App\Core\Csrf $csrf @var \App\Core\Router $router */
$user = $auth->user();
$success = $session->pull('success');
$error = $session->pull('error');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? '') !== '' ? $title . ' · ' . $appName : $appName) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= e($router->url('products.index')) ?>">🥤 <?= e($appName) ?></a>
        <nav class="nav">
            <a href="<?= e($router->url('products.index')) ?>">Products</a>
            <?php if ($user): ?>
                <a href="<?= e($router->url('transactions.index')) ?>"><?= $auth->isAdmin() ? 'Transactions' : 'My purchases' ?></a>
                <?php if ($auth->isAdmin()): ?>
                    <a href="<?= e($router->url('products.create')) ?>">+ Add product</a>
                <?php endif; ?>
                <span class="who"><?= e($user['username']) ?> <span class="badge badge-<?= e($user['role']) ?>"><?= e(ucfirst($user['role'])) ?></span></span>
                <form method="post" action="<?= e($router->url('logout')) ?>" class="inline">
                    <?= $csrf->field() ?>
                    <button type="submit" class="link-button">Log out</button>
                </form>
            <?php else: ?>
                <a href="<?= e($router->url('login')) ?>">Log in</a>
                <a href="<?= e($router->url('register')) ?>" class="btn btn-sm">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container">
    <?php if ($success): ?><div class="alert alert-success" role="status"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?= $content ?>
</main>

<footer class="container footer">Vending Machine · PHP <?= e(PHP_VERSION) ?> · <a href="/api">API</a></footer>
<script src="/assets/app.js"></script>
</body>
</html>
