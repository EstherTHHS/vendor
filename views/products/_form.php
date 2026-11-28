<?php
/** @var array $old @var array $errors @var string $action @var string $submitLabel @var string|null $method @var \App\Core\Csrf $csrf */
$field = static fn (string $name) => $old[$name] ?? '';
$err = static fn (string $name) => $errors[$name] ?? '';
?>
<form method="post" action="<?= e($action) ?>" class="card form" data-validate novalidate>
    <?= $csrf->field() ?>
    <?php if (!empty($method)): ?><input type="hidden" name="_method" value="<?= e($method) ?>"><?php endif; ?>

    <?php if ($errors): ?>
        <div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>
    <?php endif; ?>

    <div class="field <?= $err('name') ? 'has-error' : '' ?>">
        <label for="name">Name</label>
        <input id="name" name="name" type="text" maxlength="100" required
               value="<?= e($field('name')) ?>" data-label="Name">
        <small class="error" data-error-for="name"><?= e($err('name')) ?></small>
    </div>

    <div class="field <?= $err('price') ? 'has-error' : '' ?>">
        <label for="price">Price (USD)</label>
        <input id="price" name="price" type="number" step="0.001" min="0.001" required
               value="<?= e($field('price')) ?>" data-label="Price" data-positive>
        <small class="error" data-error-for="price"><?= e($err('price')) ?></small>
    </div>

    <div class="field <?= $err('quantity_available') ? 'has-error' : '' ?>">
        <label for="quantity_available">Quantity available</label>
        <input id="quantity_available" name="quantity_available" type="number" step="1" min="0" required
               value="<?= e($field('quantity_available')) ?>" data-label="Quantity available" data-integer>
        <small class="error" data-error-for="quantity_available"><?= e($err('quantity_available')) ?></small>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn"><?= e($submitLabel) ?></button>
        <a class="btn btn-ghost" href="<?= e($router->url('products.index')) ?>">Cancel</a>
    </div>
</form>
