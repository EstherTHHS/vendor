<div class="error-page">
    <h1>Error <?= (int) $status ?></h1>
    <p><?= e($message ?: 'Something went wrong.') ?></p>
    <a class="btn" href="/products">Back to products</a>
</div>
