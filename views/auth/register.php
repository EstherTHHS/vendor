<?php /** @var array $old @var array $errors @var \App\Core\Router $router @var \App\Core\Csrf $csrf */ ?>
<div class="auth">
    <h1>Register</h1>
    <form method="post" action="<?= e($router->url('register.store')) ?>" class="card form" data-validate novalidate>
        <?= $csrf->field() ?>
        <div class="field <?= isset($errors['username']) ? 'has-error' : '' ?>">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" required minlength="3" maxlength="50" autocomplete="username"
                   pattern="[A-Za-z0-9_.\-]{3,50}" value="<?= e($old['username'] ?? '') ?>" data-label="Username">
            <small class="error" data-error-for="username"><?= e($errors['username'] ?? '') ?></small>
        </div>
        <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required minlength="6" autocomplete="new-password" data-label="Password">
            <small class="error" data-error-for="password"><?= e($errors['password'] ?? '') ?></small>
        </div>
        <div class="field <?= isset($errors['password_confirmation']) ? 'has-error' : '' ?>">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                   data-label="Password confirmation" data-match="password">
            <small class="error" data-error-for="password_confirmation"><?= e($errors['password_confirmation'] ?? '') ?></small>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn">Create account</button>
            <a href="<?= e($router->url('login')) ?>">I already have an account</a>
        </div>
    </form>
</div>
