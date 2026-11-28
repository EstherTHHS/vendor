<?php
/** @var array $result @var \App\Core\Router $router @var \App\Core\SessionAuth $auth @var \App\Core\Csrf $csrf */
$items = $result['items'];
$sort = $result['sort'];
$dir = $result['dir'];
$perPage = $result['per_page'];

$sortLink = static function (string $column, string $label) use ($router, $sort, $dir, $perPage): string {
    $nextDir = ($sort === $column && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = $sort === $column ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    $url = $router->url('products.index', [], ['sort' => $column, 'dir' => $nextDir, 'per_page' => $perPage]);
    $aria = $sort === $column ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none';
    return '<a href="' . e($url) . '" aria-sort="' . $aria . '">' . e($label) . $arrow . '</a>';
};
$pageUrl = static fn (int $p): string => $router->url('products.index', [], ['page' => $p, 'sort' => $sort, 'dir' => $dir, 'per_page' => $perPage]);
?>
<div class="page-head">
    <h1>Products</h1>
    <?php if ($auth->isAdmin()): ?>
        <a class="btn" href="<?= e($router->url('products.create')) ?>">+ Add product</a>
    <?php endif; ?>
</div>

<form method="get" action="<?= e($router->url('products.index')) ?>" class="toolbar">
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <input type="hidden" name="dir" value="<?= e($dir) ?>">
    <label>Per page
        <select name="per_page" onchange="this.form.submit()">
            <?php foreach (\App\Controllers\ProductsController::PER_PAGE_OPTIONS as $n): ?>
                <option value="<?= $n ?>" <?= $n === $perPage ? 'selected' : '' ?>><?= $n ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <span class="muted"><?= (int) $result['total'] ?> product(s)</span>
</form>

<?php if ($items === []): ?>
    <p class="empty">No products yet.</p>
<?php else: ?>
<div class="table-wrap">
<table class="table">
    <thead>
    <tr>
        <th><?= $sortLink('id', 'ID') ?></th>
        <th><?= $sortLink('name', 'Name') ?></th>
        <th class="num"><?= $sortLink('price', 'Price') ?></th>
        <th class="num"><?= $sortLink('quantity_available', 'Available') ?></th>
        <th class="actions">Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($items as $p): ?>
        <tr>
            <td><?= (int) $p['id'] ?></td>
            <td><a href="<?= e($router->url('products.show', ['id' => $p['id']])) ?>"><?= e($p['name']) ?></a></td>
            <td class="num"><?= e(money($p['price'])) ?></td>
            <td class="num">
                <?php if ($p['quantity_available'] > 0): ?>
                    <?= (int) $p['quantity_available'] ?>
                <?php else: ?>
                    <span class="badge badge-out">Sold out</span>
                <?php endif; ?>
            </td>
            <td class="actions">
                <?php if ($p['quantity_available'] > 0): ?>
                    <a class="btn btn-sm" href="<?= e($router->url('products.purchase', ['id' => $p['id'], 'slug' => slugify($p['name'])])) ?>">Buy</a>
                <?php endif; ?>
                <?php if ($auth->isAdmin()): ?>
                    <a class="btn btn-sm btn-ghost" href="<?= e($router->url('products.edit', ['id' => $p['id']])) ?>">Edit</a>
                    <a class="btn btn-sm btn-danger" href="<?= e($router->url('products.delete', ['id' => $p['id']])) ?>">Delete</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php if ($result['last_page'] > 1): ?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($result['page'] > 1): ?>
        <a href="<?= e($pageUrl($result['page'] - 1)) ?>">&laquo; Prev</a>
    <?php else: ?><span class="disabled">&laquo; Prev</span><?php endif; ?>

    <?php for ($i = 1; $i <= $result['last_page']; $i++): ?>
        <?php if ($i === $result['page']): ?>
            <span class="current" aria-current="page"><?= $i ?></span>
        <?php else: ?>
            <a href="<?= e($pageUrl($i)) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($result['page'] < $result['last_page']): ?>
        <a href="<?= e($pageUrl($result['page'] + 1)) ?>">Next &raquo;</a>
    <?php else: ?><span class="disabled">Next &raquo;</span><?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
