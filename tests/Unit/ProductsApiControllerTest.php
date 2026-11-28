<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Api\ProductsApiController;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\TokenAuth;
use App\Repositories\ProductRepositoryInterface;
use App\Services\ProductValidator;
use App\Services\PurchaseException;
use App\Services\PurchaseServiceInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class ProductsApiControllerTest extends TestCase
{
    private ProductRepositoryInterface&MockObject $products;
    private PurchaseServiceInterface&MockObject $purchases;
    private TokenAuth $auth;
    private ProductsApiController $api;

    private const COKE = ['id' => 1, 'name' => 'Coke', 'price' => 3.99, 'quantity_available' => 10];

    protected function setUp(): void
    {
        $this->products  = $this->createMock(ProductRepositoryInterface::class);
        $this->purchases = $this->createMock(PurchaseServiceInterface::class);
        $this->auth      = new TokenAuth();
        $this->api = new ProductsApiController($this->products, new ProductValidator($this->products), $this->purchases, $this->auth);
    }

    private function as(string $role): void
    {
        $this->auth->setUser(['id' => 3, 'username' => 'x', 'role' => $role]);
    }

    public function testIndexReturnsDataAndMeta(): void
    {
        $this->as('user');
        $this->products->method('paginate')->with(1, 2, 'price', 'desc')->willReturn([
            'items' => [self::COKE], 'total' => 3, 'page' => 1, 'per_page' => 2, 'last_page' => 2, 'sort' => 'price', 'dir' => 'desc',
        ]);

        $res = $this->api->index(new Request('GET', '/api/products', ['per_page' => '2', 'sort' => 'price', 'dir' => 'desc']));

        self::assertSame(200, $res->status);
        self::assertSame('coke', $res->data()['data'][0]['slug']);
        self::assertSame(2, $res->data()['meta']['last_page']);
    }

    public function testStoreRequiresAdmin(): void
    {
        $this->as('user');
        $this->products->expects(self::never())->method('create');
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(403);
        $this->api->store(new Request('POST', '/api/products', [], ['name' => 'X', 'price' => 1, 'quantity_available' => 1]));
    }

    public function testStoreValidationReturns422(): void
    {
        $this->as('admin');
        $res = $this->api->store(new Request('POST', '/api/products', [], ['price' => -1, 'quantity_available' => 'x']));

        self::assertSame(422, $res->status);
        self::assertSame(['name', 'price', 'quantity_available'], array_keys($res->data()['error']['fields']));
    }

    public function testStoreCreatesProduct(): void
    {
        $this->as('admin');
        $this->products->method('nameExists')->willReturn(false);
        $this->products->expects(self::once())->method('create')->willReturn(1);
        $this->products->method('find')->willReturn(self::COKE);

        $res = $this->api->store(new Request('POST', '/api/products', [], ['name' => 'Coke', 'price' => 3.99, 'quantity_available' => 10]));

        self::assertSame(201, $res->status);
        self::assertSame('/api/products/1', $res->headers['Location']);
    }

    public function testDestroyReturns204(): void
    {
        $this->as('admin');
        $this->products->method('find')->willReturn(self::COKE);
        $this->products->expects(self::once())->method('delete')->with(1);

        self::assertSame(204, $this->api->destroy(new Request('DELETE', '/api/products/1'), 1)->status);
    }

    public function testPurchaseMapsOutOfStockTo409(): void
    {
        $this->as('user');
        $this->purchases->method('purchase')->willThrowException(new PurchaseException(PurchaseException::OUT_OF_STOCK, 'Sold out'));

        $res = $this->api->purchase(new Request('POST', '/api/products/1/purchase', [], ['quantity' => 1]), 1);

        self::assertSame(409, $res->status);
        self::assertSame('Sold out', $res->data()['error']['message']);
    }

    public function testPurchaseSuccessReturns201WithReceipt(): void
    {
        $this->as('user');
        $receipt = ['transaction_id' => 9, 'product_id' => 1, 'product_name' => 'Coke', 'quantity' => 2,
            'unit_price' => 3.99, 'total_price' => 7.98, 'remaining' => 8];
        $this->purchases->expects(self::once())->method('purchase')->with(1, 3, 2)->willReturn($receipt);

        $res = $this->api->purchase(new Request('POST', '/api/products/1/purchase', [], ['quantity' => 2]), 1);

        self::assertSame(201, $res->status);
        self::assertSame($receipt, $res->data()['data']);
    }

    public function testPurchaseWithoutTokenIs401(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(401);
        $this->api->purchase(new Request('POST', '/api/products/1/purchase', [], ['quantity' => 1]), 1);
    }
}
