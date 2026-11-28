<?php

declare(strict_types=1);

use App\Controllers\Api\ApiIndexController;
use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\ProductsApiController;
use App\Controllers\Api\TransactionsApiController;
use App\Controllers\AuthController;
use App\Controllers\ProductsController;
use App\Controllers\TransactionsController;
use App\Core\Router;

/**
 * Route table. Purchase routes are declared with #[Route] attributes on the
 * controllers and registered via registerAttributes() (attribute routing).
 */
return static function (Router $r): void {
    // ---- Auth (web, session based) ----
    $r->get('/login', [AuthController::class, 'loginForm'], ['guest'], 'login');
    $r->post('/login', [AuthController::class, 'login'], ['guest', 'csrf'], 'login.store');
    $r->get('/register', [AuthController::class, 'registerForm'], ['guest'], 'register');
    $r->post('/register', [AuthController::class, 'register'], ['guest', 'csrf'], 'register.store');
    $r->post('/logout', [AuthController::class, 'logout'], ['csrf'], 'logout');

    // ---- Products (web) ----
    $r->get('/', [ProductsController::class, 'index'], [], 'home');
    $r->get('/products', [ProductsController::class, 'index'], [], 'products.index');
    $r->get('/products/create', [ProductsController::class, 'create'], ['admin'], 'products.create');
    $r->post('/products', [ProductsController::class, 'store'], ['admin', 'csrf'], 'products.store');
    $r->get('/products/{id}', [ProductsController::class, 'show'], [], 'products.show');
    $r->get('/products/{id}/edit', [ProductsController::class, 'edit'], ['admin'], 'products.edit');
    $r->put('/products/{id}', [ProductsController::class, 'update'], ['admin', 'csrf'], 'products.update');
    $r->get('/products/{id}/delete', [ProductsController::class, 'delete'], ['admin'], 'products.delete');
    $r->delete('/products/{id}', [ProductsController::class, 'destroy'], ['admin', 'csrf'], 'products.destroy');
    // Purchase: GET|POST /products/{id}-{slug}/purchase  → #[Route] on ProductsController
    $r->registerAttributes(ProductsController::class);

    $r->get('/transactions', [TransactionsController::class, 'index'], ['auth'], 'transactions.index');

    // ---- REST API (JWT) ----
    $r->get('/api', [ApiIndexController::class, 'index'], [], 'api.index');
    $r->post('/api/auth/login', [AuthApiController::class, 'login'], [], 'api.login');
    $r->get('/api/auth/me', [AuthApiController::class, 'me'], ['api.auth'], 'api.me');

    $r->get('/api/products', [ProductsApiController::class, 'index'], ['api.auth'], 'api.products.index');
    $r->get('/api/products/{id}', [ProductsApiController::class, 'show'], ['api.auth'], 'api.products.show');
    $r->post('/api/products', [ProductsApiController::class, 'store'], ['api.auth', 'api.admin'], 'api.products.store');
    $r->put('/api/products/{id}', [ProductsApiController::class, 'update'], ['api.auth', 'api.admin'], 'api.products.update');
    $r->delete('/api/products/{id}', [ProductsApiController::class, 'destroy'], ['api.auth', 'api.admin'], 'api.products.destroy');
    // POST /api/products/{id}/purchase → #[Route] on ProductsApiController
    $r->registerAttributes(ProductsApiController::class);

    $r->get('/api/transactions', [TransactionsApiController::class, 'index'], ['api.auth'], 'api.transactions.index');
    $r->get('/api/transactions/{id}', [TransactionsApiController::class, 'show'], ['api.auth'], 'api.transactions.show');
};
