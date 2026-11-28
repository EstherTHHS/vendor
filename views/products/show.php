<?php /** @var array $product @var \App\Core\Router $router @var \App\Core\SessionAuth $auth */ ?>
<div class="page-head">
    <h1><?= e($product['name']) ?></h1>
    <a href="<?= e($router->url('products.index')) ?>">&larr; Back to products</a>
</div>
<div class="card">
    <dl class="details">
        <dt>ID</dt><dd><?= (int) $product['id'] ?></dd>
        <dt>Name</dt><dd><?= e($product['name']) ?></dd>
        <dt>Price</dt><dd><?= e(money($product['price'])) ?></dd>
        <dt>Quantity available</dt><dd><?= (int) $product['quantity_available'] ?></dd>
        <dt>Last updated</dt><dd><?= e($product['updated_at'] ?? '') ?></dd>
    </dl>
    <div class="form-actions">
        <?php if ($product['quantity_available'] > 0): ?>
            <a class="btn" href="<?= e($router->url('products.purchase', ['id' => $product['id'], 'slug' => slugify($product['name'])])) ?>">Buy</a>
        <?php endif; ?>
        <?php if ($auth->isAdmin()): ?>
            <a class="btn btn-ghost" href="<?= e($router->url('products.edit', ['id' => $product['id']])) ?>">Edit</a>
            <a class="btn btn-danger" href="<?= e($router->url('products.delete', ['id' => $product['id']])) ?>">Delete</a>
        <?php endif; ?>
    </div>
</div>
