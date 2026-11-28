<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Api\ProductsApiController;
use App\Controllers\ProductsController;
use App\Core\HttpException;
use App\Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        (require dirname(__DIR__, 2) . '/config/routes.php')($this->router);
    }

    public function testCrudRoutes(): void
    {
        self::assertSame([ProductsController::class, 'index'], $this->router->match('GET', '/products')['handler']);
        self::assertSame([ProductsController::class, 'create'], $this->router->match('GET', '/products/create')['handler']);
        self::assertSame([ProductsController::class, 'store'], $this->router->match('POST', '/products')['handler']);

        $show = $this->router->match('GET', '/products/12');
        self::assertSame([ProductsController::class, 'show'], $show['handler']);
        self::assertSame(['id' => 12], $show['params']);

        self::assertSame([ProductsController::class, 'update'], $this->router->match('PUT', '/products/12')['handler']);
        self::assertSame([ProductsController::class, 'destroy'], $this->router->match('DELETE', '/products/12')['handler']);
        self::assertSame(['admin', 'csrf'], $this->router->match('DELETE', '/products/12')['middleware']);
    }

    public function testAttributeRoutedPurchaseUrls(): void
    {
        $get = $this->router->match('GET', '/products/3-diet-coke/purchase');
        self::assertSame([ProductsController::class, 'purchaseForm'], $get['handler']);
        self::assertSame(['id' => 3, 'slug' => 'diet-coke'], $get['params']);
        self::assertSame(['auth'], $get['middleware']);

        $post = $this->router->match('POST', '/products/3-diet-coke/purchase');
        self::assertSame([ProductsController::class, 'purchase'], $post['handler']);
        self::assertSame(['auth', 'csrf'], $post['middleware']);

        self::assertSame([ProductsApiController::class, 'purchase'], $this->router->match('POST', '/api/products/3/purchase')['handler']);
    }

    public function testUrlGeneration(): void
    {
        self::assertSame('/products/1-coke/purchase', $this->router->url('products.purchase', ['id' => 1, 'slug' => 'coke']));
        self::assertSame('/products?sort=price&dir=desc', $this->router->url('products.index', [], ['sort' => 'price', 'dir' => 'desc']));
    }

    public function testNotFound(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);
        $this->router->match('GET', '/products/abc');
    }

    public function testMethodNotAllowed(): void
    {
        try {
            $this->router->match('PATCH', '/products');
            self::fail('Expected 405');
        } catch (HttpException $e) {
            self::assertSame(405, $e->status);
        }
    }

    public function testSlugMustBeLowercaseKebab(): void
    {
        $this->expectException(HttpException::class);
        $this->router->match('GET', '/products/1-Coke!/purchase');
    }
}
