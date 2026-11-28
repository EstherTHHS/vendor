<?php

declare(strict_types=1);

use App\Controllers\Api\ApiIndexController;
use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\ProductsApiController;
use App\Controllers\Api\TransactionsApiController;
use App\Controllers\AuthController;
use App\Controllers\ProductsController;
use App\Controllers\TransactionsController;
use App\Core\Container;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\JwtService;
use App\Core\Kernel;
use App\Core\Router;
use App\Core\Session;
use App\Core\SessionAuth;
use App\Core\TokenAuth;
use App\Core\View;
use App\Core\ViewInterface;
use App\Middleware\Middleware;
use App\Repositories\ProductRepository;
use App\Repositories\ProductRepositoryInterface;
use App\Repositories\TransactionRepository;
use App\Repositories\TransactionRepositoryInterface;
use App\Repositories\UserRepository;
use App\Repositories\UserRepositoryInterface;
use App\Services\ProductValidator;
use App\Services\PurchaseService;
use App\Services\PurchaseServiceInterface;

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/src/Core/helpers.php';

/**
 * Builds the DI container (composition root) and returns the HTTP kernel.
 * @return array{0: Kernel, 1: Container}
 */
return static function (): array {
    $config = require __DIR__ . '/config.php';
    $c = new Container();

    $c->instance('config', $config);
    $c->set(Database::class, fn () => new Database($config['db']));
    $c->set(Session::class, fn () => new Session());
    $c->set(Csrf::class, fn (Container $c) => new Csrf($c->get(Session::class)));
    $c->set(Router::class, function () {
        $router = new Router();
        (require __DIR__ . '/routes.php')($router);
        return $router;
    });
    $c->set(JwtService::class, fn () => new JwtService($config['jwt']['secret'], $config['jwt']['ttl'], $config['jwt']['issuer'] ?: 'vending-machine'));

    // Repositories & services
    $c->set(ProductRepositoryInterface::class, fn (Container $c) => new ProductRepository($c->get(Database::class)));
    $c->set(UserRepositoryInterface::class, fn (Container $c) => new UserRepository($c->get(Database::class)));
    $c->set(TransactionRepositoryInterface::class, fn (Container $c) => new TransactionRepository($c->get(Database::class)));
    $c->set(ProductValidator::class, fn (Container $c) => new ProductValidator($c->get(ProductRepositoryInterface::class)));
    $c->set(PurchaseServiceInterface::class, fn (Container $c) => new PurchaseService(
        $c->get(Database::class),
        $c->get(ProductRepositoryInterface::class),
        $c->get(TransactionRepositoryInterface::class),
    ));

    // Auth: session for web, JWT claims for API
    $c->set(SessionAuth::class, fn (Container $c) => new SessionAuth($c->get(Session::class), $c->get(UserRepositoryInterface::class)));
    $c->set(TokenAuth::class, fn () => new TokenAuth());

    $c->set(ViewInterface::class, function (Container $c) use ($config) {
        return new View(dirname(__DIR__) . '/views', [
            'auth'    => $c->get(SessionAuth::class),
            'session' => $c->get(Session::class),
            'csrf'    => $c->get(Csrf::class),
            'router'  => $c->get(Router::class),
            'appName' => 'Vending Machine',
        ]);
    });

    // Controllers (constructor injection)
    $c->set(ProductsController::class, fn (Container $c) => new ProductsController(
        $c->get(ProductRepositoryInterface::class),
        $c->get(ProductValidator::class),
        $c->get(PurchaseServiceInterface::class),
        $c->get(SessionAuth::class),
        $c->get(ViewInterface::class),
        $c->get(Session::class),
        $c->get(Router::class),
    ));
    $c->set(AuthController::class, fn (Container $c) => new AuthController(
        $c->get(SessionAuth::class),
        $c->get(UserRepositoryInterface::class),
        $c->get(ViewInterface::class),
        $c->get(Session::class),
        $c->get(Router::class),
    ));
    $c->set(TransactionsController::class, fn (Container $c) => new TransactionsController(
        $c->get(TransactionRepositoryInterface::class),
        $c->get(SessionAuth::class),
        $c->get(ViewInterface::class),
    ));
    $c->set(ApiIndexController::class, fn () => new ApiIndexController());
    $c->set(AuthApiController::class, fn (Container $c) => new AuthApiController(
        $c->get(UserRepositoryInterface::class),
        $c->get(JwtService::class),
        $c->get(TokenAuth::class),
    ));
    $c->set(ProductsApiController::class, fn (Container $c) => new ProductsApiController(
        $c->get(ProductRepositoryInterface::class),
        $c->get(ProductValidator::class),
        $c->get(PurchaseServiceInterface::class),
        $c->get(TokenAuth::class),
    ));
    $c->set(TransactionsApiController::class, fn (Container $c) => new TransactionsApiController(
        $c->get(TransactionRepositoryInterface::class),
        $c->get(TokenAuth::class),
    ));

    $kernel = new Kernel($c->get(Router::class), $c, Middleware::map($c), (bool) $config['app']['debug']);
    return [$kernel, $c];
};
