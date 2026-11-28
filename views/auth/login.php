<?php /** @var array $old @var array $errors @var \App\Core\Router $router @var \App\Core\Csrf $csrf */ ?>
<div class="auth">
    <h1>Log in</h1>
    <form method="post" action="<?= e($router->url('login.store')) ?>" class="card form" data-validate novalidate>
        <?= $csrf->field() ?>
        <div class="field <?= isset($errors['username']) ? 'has-error' : '' ?>">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" required autocomplete="username" autofocus
                   value="<?= e($old['username'] ?? '') ?>" data-label="Username">
            <small class="error" data-error-for="username"><?= e($errors['username'] ?? '') ?></small>
        </div>
        <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" data-label="Password">
            <small class="error" data-error-for="password"><?= e($errors['password'] ?? '') ?></small>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn">Log in</button>
            <a href="<?= e($router->url('register')) ?>">Create an account</a>
        </div>
        <p class="muted demo">Demo: <code>admin / admin123</code> (Admin) · <code>user / user123</code> (User)</p>
    </form>
</div>
