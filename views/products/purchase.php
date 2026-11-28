<?php
/** @var array $product @var array $old @var array $errors @var \App\Core\Router $router @var \App\Core\Csrf $csrf */
$max = min((int) $product['quantity_available'], \App\Services\PurchaseService::MAX_QUANTITY);
$action = $router->url('products.purchase.store', ['id' => $product['id'], 'slug' => slugify($product['name'])]);
?>
<div class="page-head">
    <h1>Buy <?= e($product['name']) ?></h1>
    <a href="<?= e($router->url('products.index')) ?>">&larr; Back to products</a>
</div>

<div class="purchase">
    <div class="card product-card">
        <div class="product-emoji" aria-hidden="true">🥤</div>
        <h2><?= e($product['name']) ?></h2>
        <p class="price"><?= e(money($product['price'])) ?></p>
        <p class="muted">
            <?php if ($product['quantity_available'] > 0): ?>
                <?= (int) $product['quantity_available'] ?> available
            <?php else: ?>
                <span class="badge badge-out">Sold out</span>
            <?php endif; ?>
        </p>
    </div>

    <form method="post" action="<?= e($action) ?>" class="card form" data-validate novalidate>
        <?= $csrf->field() ?>
        <div class="field <?= isset($errors['quantity']) ? 'has-error' : '' ?>">
            <label for="quantity">Quantity</label>
            <input id="quantity" name="quantity" type="number" min="1" max="<?= max(1, $max) ?>" step="1" required
                   value="<?= e($old['quantity'] ?? 1) ?>" data-label="Quantity" data-integer
                   data-price="<?= e($product['price']) ?>" <?= $max < 1 ? 'disabled' : '' ?>>
            <small class="error" data-error-for="quantity"><?= e($errors['quantity'] ?? '') ?></small>
        </div>
        <p class="total">Total: <strong data-total><?= e(money($product['price'] * (int) ($old['quantity'] ?? 1))) ?></strong></p>
        <div class="form-actions">
            <button type="submit" class="btn" <?= $max < 1 ? 'disabled' : '' ?>>Confirm purchase</button>
        </div>
    </form>
</div>
