<?php /** @var \App\Core\View $view @var \App\Core\Router $router */ ?>
<h1>Add product</h1>
<?= $view->partial('products/_form', ['old' => $old, 'errors' => $errors] + [
    'action' => $router->url('products.store'),
    'submitLabel' => 'Create product',
    'method' => null,
]) ?>
