<?php /** @var array $result @var string $title @var \App\Core\Router $router @var \App\Core\SessionAuth $auth */ ?>
<h1><?= e($title) ?></h1>
<?php if ($result['items'] === []): ?>
    <p class="empty">No transactions yet.</p>
<?php else: ?>
<div class="table-wrap">
<table class="table">
    <thead><tr>
        <th>#</th><th>Date</th><?php if ($auth->isAdmin()): ?><th>User</th><?php endif; ?>
        <th>Product</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Total</th>
    </tr></thead>
    <tbody>
    <?php foreach ($result['items'] as $t): ?>
        <tr>
            <td><?= (int) $t['id'] ?></td>
            <td><?= e($t['created_at']) ?></td>
            <?php if ($auth->isAdmin()): ?><td><?= e($t['username']) ?></td><?php endif; ?>
            <td><?= e($t['product_name']) ?></td>
            <td class="num"><?= (int) $t['quantity'] ?></td>
            <td class="num"><?= e(money($t['unit_price'])) ?></td>
            <td class="num"><?= e(money($t['total_price'])) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php if ($result['last_page'] > 1): ?>
<nav class="pagination">
    <?php for ($i = 1; $i <= $result['last_page']; $i++): ?>
        <?php if ($i === $result['page']): ?><span class="current"><?= $i ?></span>
        <?php else: ?><a href="<?= e($router->url('transactions.index', [], ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
    <?php endfor; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
