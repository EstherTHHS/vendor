<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\ProductsController;
use App\Core\AuthInterface;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Core\ViewInterface;
use App\Repositories\ProductRepositoryInterface;
use App\Services\ProductValidator;
use App\Services\PurchaseException;
use App\Services\PurchaseServiceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * ProductsController is tested in isolation: repository, purchase service, auth and view are
 * mocks injected through the constructor, so no database or session is touched.
 */
final class ProductsControllerTest extends TestCase
{
    private ProductRepositoryInterface&MockObject $products;
    private PurchaseServiceInterface&MockObject $purchases;
    private AuthInterface&MockObject $auth;
    private ViewInterface&MockObject $view;
    private Session $session;
    /** @var array<string, mixed> */
    private array $sessionStore = [];
    private ProductsController $controller;

    /** Captures the last render() call. */
    private ?string $renderedTemplate = null;
    /** @var array<string, mixed> */
    private array $renderedData = [];

    private const COKE = ['id' => 1, 'name' => 'Coke', 'price' => 3.99, 'quantity_available' => 10];

    protected function setUp(): void
    {
        $this->products  = $this->createMock(ProductRepositoryInterface::class);
        $this->purchases = $this->createMock(PurchaseServiceInterface::class);
        $this->auth      = $this->createMock(AuthInterface::class);
        $this->view      = $this->createMock(ViewInterface::class);
        $this->session   = new Session($this->sessionStore);

        $this->view->method('render')->willReturnCallback(function (string $template, array $data): string {
            $this->renderedTemplate = $template;
            $this->renderedData = $data;
            return "<rendered:$template>";
        });

        $router = new Router();
        (require dirname(__DIR__, 2) . '/config/routes.php')($router);

        $this->controller = new ProductsController(
            $this->products,
            new ProductValidator($this->products),
            $this->purchases,
            $this->auth,
            $this->view,
            $this->session,
            $router,
        );
    }

    // ------------------------------------------------------------------ helpers

    private function actingAs(?string $role, int $id = 7): void
    {
        $this->auth->method('check')->willReturn($role !== null);
        $this->auth->method('id')->willReturn($role !== null ? $id : null);
        $this->auth->method('isAdmin')->willReturn($role === AuthInterface::ROLE_ADMIN);
        $this->auth->method('hasRole')->willReturnCallback(fn (string $r) => $r === $role);
        $this->auth->method('requireLogin')->willReturnCallback(function () use ($role): void {
            if ($role === null) {
                throw new HttpException(401);
            }
        });
        $this->auth->method('requireRole')->willReturnCallback(function (string $r) use ($role): void {
            if ($role === null) {
                throw new HttpException(401);
            }
            if ($r !== $role) {
                throw new HttpException(403);
            }
        });
    }

    private static function get(array $query = []): Request
    {
        return new Request('GET', '/products', $query);
    }

    private static function post(array $body): Request
    {
        return new Request('POST', '/products', [], $body);
    }

    private function expectHttpStatus(int $status, callable $fn): void
    {
        try {
            $fn();
            self::fail("Expected HttpException($status)");
        } catch (HttpException $e) {
            self::assertSame($status, $e->status);
        }
    }

    private static function paginated(array $items = [], array $overrides = []): array
    {
        return $overrides + [
            'items' => $items, 'total' => count($items), 'page' => 1, 'per_page' => 10,
            'last_page' => 1, 'sort' => 'id', 'dir' => 'asc',
        ];
    }

    // ------------------------------------------------------------------ index (pagination + sorting)

    public function testIndexPassesPaginationAndSortingToRepository(): void
    {
        $this->products->expects(self::once())
            ->method('paginate')
            ->with(2, 5, 'price', 'desc')
            ->willReturn(self::paginated([self::COKE], ['page' => 2, 'per_page' => 5, 'sort' => 'price', 'dir' => 'desc']));

        $response = $this->controller->index(self::get(['page' => '2', 'per_page' => '5', 'sort' => 'price', 'dir' => 'desc']));

        self::assertSame(200, $response->status);
        self::assertSame('products/index', $this->renderedTemplate);
        self::assertSame([self::COKE], $this->renderedData['result']['items']);
    }

    public function testIndexUsesDefaultsForMissingOrInvalidParameters(): void
    {
        // Invalid page (<1) is clamped to 1, unsupported per_page falls back to 10.
        $this->products->expects(self::once())
            ->method('paginate')
            ->with(1, 10, 'id', 'asc')
            ->willReturn(self::paginated());

        $this->controller->index(self::get(['page' => '-3', 'per_page' => '1000']));
    }

    public function testIndexIsPublic(): void
    {
        $this->actingAs(null);
        $this->products->method('paginate')->willReturn(self::paginated());

        self::assertSame(200, $this->controller->index(self::get())->status);
    }

    // ------------------------------------------------------------------ show

    public function testShowRendersProduct(): void
    {
        $this->products->method('find')->with(1)->willReturn(self::COKE);

        $response = $this->controller->show(self::get(), 1);

        self::assertSame(200, $response->status);
        self::assertSame('products/show', $this->renderedTemplate);
        self::assertSame(self::COKE, $this->renderedData['product']);
    }

    public function testShowReturns404ForUnknownProduct(): void
    {
        $this->products->method('find')->willReturn(null);
        $this->expectHttpStatus(404, fn () => $this->controller->show(self::get(), 999));
    }

    // ------------------------------------------------------------------ role-based access control

    /** @return array<string, array{0: string, 1: ?string, 2: int}> */
    public static function adminActionsProvider(): array
    {
        $cases = [];
        foreach (['create', 'store', 'edit', 'update', 'delete', 'destroy'] as $action) {
            $cases["$action as user"]  = [$action, AuthInterface::ROLE_USER, 403];
            $cases["$action as guest"] = [$action, null, 401];
        }
        return $cases;
    }

    #[DataProvider('adminActionsProvider')]
    public function testManagementActionsRequireAdmin(string $action, ?string $role, int $status): void
    {
        $this->actingAs($role);
        $this->products->expects(self::never())->method('create');
        $this->products->expects(self::never())->method('update');
        $this->products->expects(self::never())->method('delete');

        $request = self::post(['name' => 'X', 'price' => '1', 'quantity_available' => '1']);
        $this->expectHttpStatus($status, fn () => in_array($action, ['create', 'store'], true)
            ? $this->controller->$action($request)
            : $this->controller->$action($request, 1));
    }

    public function testAdminCanOpenCreateForm(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);

        $response = $this->controller->create(self::get());

        self::assertSame(200, $response->status);
        self::assertSame('products/create', $this->renderedTemplate);
    }

    // ------------------------------------------------------------------ store (validation)

    public function testStoreCreatesProductAndRedirects(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);
        $this->products->method('nameExists')->willReturn(false);
        $this->products->expects(self::once())
            ->method('create')
            ->with(['name' => 'Sprite', 'price' => '2.50', 'quantity_available' => 5])
            ->willReturn(42);

        $response = $this->controller->store(self::post(['name' => '  Sprite ', 'price' => '2.50', 'quantity_available' => '5']));

        self::assertSame(302, $response->status);
        self::assertSame('/products/42', $response->headers['Location']);
        self::assertStringContainsString('Sprite', $this->session->pull('success'));
    }

    public function testStoreAcceptsThreeDecimalPriceAndZeroQuantity(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);
        $this->products->method('nameExists')->willReturn(false);
        $this->products->expects(self::once())->method('create')
            ->with(['name' => 'Pepsi', 'price' => '6.885', 'quantity_available' => 0])
            ->willReturn(2);

        $response = $this->controller->store(self::post(['name' => 'Pepsi', 'price' => '6.885', 'quantity_available' => '0']));

        self::assertSame(302, $response->status);
    }

    /** @return array<string, array{0: array<string,string>, 1: string, 2: string}> */
    public static function invalidProductProvider(): array
    {
        $valid = ['name' => 'Sprite', 'price' => '1.00', 'quantity_available' => '1'];
        return [
            'missing name'          => [['name' => ''] + $valid, 'name', 'Name is required.'],
            'whitespace name'       => [['name' => '   '] + $valid, 'name', 'Name is required.'],
            'missing price'         => [['price' => ''] + $valid, 'price', 'Price is required.'],
            'zero price'            => [['price' => '0'] + $valid, 'price', 'Price must be greater than 0.'],
            'negative price'        => [['price' => '-1.5'] + $valid, 'price', 'Price must be greater than 0.'],
            'non-numeric price'     => [['price' => 'abc'] + $valid, 'price', 'Price must be a number.'],
            'too many decimals'     => [['price' => '1.2345'] + $valid, 'price', 'Price may have at most 3 decimal places.'],
            'missing quantity'      => [['quantity_available' => ''] + $valid, 'quantity_available', 'Quantity available is required.'],
            'negative quantity'     => [['quantity_available' => '-1'] + $valid, 'quantity_available', 'Quantity available must be at least 0.'],
            'fractional quantity'   => [['quantity_available' => '1.5'] + $valid, 'quantity_available', 'Quantity available must be a whole number.'],
            'name too long'         => [['name' => str_repeat('a', 101)] + $valid, 'name', 'Name must be at most 100 characters.'],
        ];
    }

    #[DataProvider('invalidProductProvider')]
    public function testStoreRejectsInvalidInput(array $input, string $field, string $message): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);
        $this->products->method('nameExists')->willReturn(false);
        $this->products->expects(self::never())->method('create');

        $response = $this->controller->store(self::post($input));

        self::assertSame(422, $response->status);
        self::assertSame('products/create', $this->renderedTemplate);
        self::assertSame($message, $this->renderedData['errors'][$field]);
        self::assertSame($input, $this->renderedData['old'], 'Old input is re-populated in the form');
    }

    public function testStoreRejectsDuplicateName(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);
        $this->products->method('nameExists')->with('Coke', null)->willReturn(true);
        $this->products->expects(self::never())->method('create');

        $response = $this->controller->store(self::post(['name' => 'Coke', 'price' => '1', 'quantity_available' => '1']));

        self::assertSame(422, $response->status);
        self::assertSame('A product with this name already exists.', $this->renderedData['errors']['name']);
    }

    // ------------------------------------------------------------------ edit / update / destroy

    public function testEditPrefillsForm(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);
        $this->products->method('find')->willReturn(self::COKE);

        $this->controller->edit(self::get(), 1);

        self::assertSame('products/edit', $this->renderedTemplate);
        self::assertSame(self::COKE, $this->renderedData['old']);
    }

    public function testUpdateSavesAndRedirects(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);
        $this->products->method('find')->willReturn(self::COKE);
        $this->products->expects(self::once())->method('nameExists')->with('Coke Zero', 1)->willReturn(false);
        $this->products->expects(self::once())->method('update')
            ->with(1, ['name' => 'Coke Zero', 'price' => '4.25', 'quantity_available' => 3])
            ->willReturn(true);

        $response = $this->controller->update(self::post(['name' => 'Coke Zero', 'price' => '4.25', 'quantity_available' => '3']), 1);

        self::assertSame(302, $response->status);
        self::assertSame('/products/1', $response->headers['Location']);
    }

    public function testUpdateWithInvalidInputRerendersEditForm(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);
        $this->products->method('find')->willReturn(self::COKE);
        $this->products->expects(self::never())->method('update');

        $response = $this->controller->update(self::post(['name' => 'Coke', 'price' => '-2', 'quantity_available' => '3']), 1);

        self::assertSame(422, $response->status);
        self::assertSame('products/edit', $this->renderedTemplate);
        self::assertArrayHasKey('price', $this->renderedData['errors']);
    }

    public function testUpdateUnknownProductReturns404(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);
        $this->products->method('find')->willReturn(null);
        $this->products->expects(self::never())->method('update');

        $this->expectHttpStatus(404, fn () => $this->controller->update(self::post([]), 999));
    }

    public function testDeleteShowsConfirmation(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);
        $this->products->method('find')->willReturn(self::COKE);
        $this->products->expects(self::never())->method('delete');

        $this->controller->delete(self::get(), 1);

        self::assertSame('products/delete', $this->renderedTemplate);
    }

    public function testDestroyDeletesAndRedirects(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);
        $this->products->method('find')->willReturn(self::COKE);
        $this->products->expects(self::once())->method('delete')->with(1)->willReturn(true);

        $response = $this->controller->destroy(self::post([]), 1);

        self::assertSame(302, $response->status);
        self::assertSame('/products', $response->headers['Location']);
    }

    public function testDestroyUnknownProductReturns404(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN);
        $this->products->method('find')->willReturn(null);
        $this->products->expects(self::never())->method('delete');

        $this->expectHttpStatus(404, fn () => $this->controller->destroy(self::post([]), 5));
    }

    // ------------------------------------------------------------------ purchase

    public function testPurchaseFormRequiresLogin(): void
    {
        $this->actingAs(null);
        $this->expectHttpStatus(401, fn () => $this->controller->purchaseForm(self::get(), 1, 'coke'));
    }

    public function testPurchaseFormRendersProduct(): void
    {
        $this->actingAs(AuthInterface::ROLE_USER);
        $this->products->method('find')->willReturn(self::COKE);

        $response = $this->controller->purchaseForm(self::get(), 1, 'coke');

        self::assertSame(200, $response->status);
        self::assertSame('products/purchase', $this->renderedTemplate);
        self::assertSame(self::COKE, $this->renderedData['product']);
    }

    public function testPurchaseFormRedirectsWrongSlugToCanonicalUrl(): void
    {
        $this->actingAs(AuthInterface::ROLE_USER);
        $this->products->method('find')->willReturn(self::COKE);

        $response = $this->controller->purchaseForm(self::get(), 1, 'pepsi');

        self::assertSame(301, $response->status);
        self::assertSame('/products/1-coke/purchase', $response->headers['Location']);
    }

    public function testPurchaseSucceeds(): void
    {
        $this->actingAs(AuthInterface::ROLE_USER, id: 7);
        $this->products->method('find')->willReturn(self::COKE);
        $this->purchases->expects(self::once())
            ->method('purchase')
            ->with(1, 7, 2)
            ->willReturn([
                'transaction_id' => 99, 'product_id' => 1, 'product_name' => 'Coke', 'quantity' => 2,
                'unit_price' => 3.99, 'total_price' => 7.98, 'remaining' => 8,
            ]);

        $response = $this->controller->purchase(self::post(['quantity' => '2']), 1, 'coke');

        self::assertSame(302, $response->status);
        self::assertSame('/products/1-coke/purchase', $response->headers['Location']);
        self::assertSame('You bought 2 × Coke for $7.98. Thank you!', $this->session->pull('success'));
    }

    public function testAdminCanAlsoPurchase(): void
    {
        $this->actingAs(AuthInterface::ROLE_ADMIN, id: 1);
        $this->products->method('find')->willReturn(self::COKE);
        $this->purchases->expects(self::once())->method('purchase')->with(1, 1, 1)->willReturn([
            'transaction_id' => 1, 'product_id' => 1, 'product_name' => 'Coke', 'quantity' => 1,
            'unit_price' => 3.99, 'total_price' => 3.99, 'remaining' => 9,
        ]);

        self::assertSame(302, $this->controller->purchase(self::post(['quantity' => '1']), 1, 'coke')->status);
    }

    public function testPurchaseRequiresLogin(): void
    {
        $this->actingAs(null);
        $this->purchases->expects(self::never())->method('purchase');
        $this->expectHttpStatus(401, fn () => $this->controller->purchase(self::post(['quantity' => '1']), 1, 'coke'));
    }

    /** @return array<string, array{0: mixed}> */
    public static function nonIntegerQuantityProvider(): array
    {
        return [
            'empty'    => [''],
            'missing'  => [null],
            'text'     => ['two'],
            'decimal'  => ['1.5'],
            'array'    => [['1']],
        ];
    }

    #[DataProvider('nonIntegerQuantityProvider')]
    public function testPurchaseRejectsNonIntegerQuantity(mixed $quantity): void
    {
        $this->actingAs(AuthInterface::ROLE_USER);
        $this->products->method('find')->willReturn(self::COKE);
        $this->purchases->expects(self::never())->method('purchase');

        $response = $this->controller->purchase(self::post(['quantity' => $quantity]), 1, 'coke');

        self::assertSame(422, $response->status);
        self::assertSame('Quantity must be a whole number.', $this->renderedData['errors']['quantity']);
    }

    public function testPurchaseShowsOutOfStockError(): void
    {
        $this->actingAs(AuthInterface::ROLE_USER);
        $this->products->method('find')->willReturn(['quantity_available' => 1] + self::COKE);
        $this->purchases->method('purchase')->willThrowException(
            new PurchaseException(PurchaseException::OUT_OF_STOCK, 'Not enough stock for Coke. Only 1 left.')
        );

        $response = $this->controller->purchase(self::post(['quantity' => '5']), 1, 'coke');

        self::assertSame(422, $response->status);
        self::assertSame('products/purchase', $this->renderedTemplate);
        self::assertSame('Not enough stock for Coke. Only 1 left.', $this->renderedData['errors']['quantity']);
        self::assertSame('5', $this->renderedData['old']['quantity']);
    }

    public function testPurchaseShowsInvalidQuantityError(): void
    {
        $this->actingAs(AuthInterface::ROLE_USER);
        $this->products->method('find')->willReturn(self::COKE);
        $this->purchases->method('purchase')->willThrowException(
            new PurchaseException(PurchaseException::INVALID_QUANTITY, 'Quantity must be between 1 and 100.')
        );

        $response = $this->controller->purchase(self::post(['quantity' => '0']), 1, 'coke');

        self::assertSame(422, $response->status);
        self::assertSame('Quantity must be between 1 and 100.', $this->renderedData['errors']['quantity']);
    }

    public function testPurchaseOfUnknownProductReturns404(): void
    {
        $this->actingAs(AuthInterface::ROLE_USER);
        $this->products->method('find')->willReturn(null);
        $this->purchases->expects(self::never())->method('purchase');

        $this->expectHttpStatus(404, fn () => $this->controller->purchase(self::post(['quantity' => '1']), 999, 'x'));
    }

    public function testPurchaseOfProductDeletedMidwayReturns404(): void
    {
        $this->actingAs(AuthInterface::ROLE_USER);
        $this->products->method('find')->willReturn(self::COKE);
        $this->purchases->method('purchase')->willThrowException(
            new PurchaseException(PurchaseException::NOT_FOUND, 'Product not found.')
        );

        $this->expectHttpStatus(404, fn () => $this->controller->purchase(self::post(['quantity' => '1']), 1, 'coke'));
    }
}
