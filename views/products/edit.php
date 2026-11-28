<?php /** @var \App\Core\View $view @var \App\Core\Router $router @var array $product */ ?>
<h1>Edit product #<?= (int) $product['id'] ?></h1>
<?= $view->partial('products/_form', ['old' => $old, 'errors' => $errors] + [
    'action' => $router->url('products.update', ['id' => $product['id']]),
    'submitLabel' => 'Save changes',
    'method' => 'PUT',
]) ?>
