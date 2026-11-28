<?php /** @var array $product @var \App\Core\Router $router @var \App\Core\Csrf $csrf */ ?>
<h1>Delete product</h1>
<div class="card">
    <p>Are you sure you want to delete <strong><?= e($product['name']) ?></strong>
        (<?= e(money($product['price'])) ?>, <?= (int) $product['quantity_available'] ?> in stock)?</p>
    <p class="muted">Past transactions are kept; they will just no longer link to this product.</p>
    <form method="post" action="<?= e($router->url('products.destroy', ['id' => $product['id']])) ?>" class="form-actions">
        <?= $csrf->field() ?>
        <input type="hidden" name="_method" value="DELETE">
        <button type="submit" class="btn btn-danger">Yes, delete</button>
        <a class="btn btn-ghost" href="<?= e($router->url('products.index')) ?>">Cancel</a>
    </form>
</div>
