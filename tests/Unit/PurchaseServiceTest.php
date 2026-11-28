<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\TransactionManagerInterface;
use App\Repositories\ProductRepositoryInterface;
use App\Repositories\TransactionRepositoryInterface;
use App\Services\PurchaseException;
use App\Services\PurchaseService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PurchaseServiceTest extends TestCase
{
    private ProductRepositoryInterface&MockObject $products;
    private TransactionRepositoryInterface&MockObject $transactions;
    /** Fake transaction manager that records commit/rollback. */
    private TransactionManagerInterface $tx;
    public int $commits = 0;
    public int $rollbacks = 0;
    private PurchaseService $service;

    protected function setUp(): void
    {
        $this->products     = $this->createMock(ProductRepositoryInterface::class);
        $this->transactions = $this->createMock(TransactionRepositoryInterface::class);
        $test = $this;
        $this->tx = new class ($test) implements TransactionManagerInterface {
            public function __construct(private PurchaseServiceTest $test)
            {
            }

            public function transaction(callable $callback): mixed
            {
                try {
                    $result = $callback();
                    $this->test->commits++;
                    return $result;
                } catch (\Throwable $e) {
                    $this->test->rollbacks++;
                    throw $e;
                }
            }
        };
        $this->service = new PurchaseService($this->tx, $this->products, $this->transactions);
    }

    private function product(float $price = 6.885, int $qty = 10): array
    {
        return ['id' => 2, 'name' => 'Pepsi', 'price' => $price, 'quantity_available' => $qty];
    }

    public function testPurchaseDecrementsStockAndLogsTransaction(): void
    {
        $this->products->expects(self::once())->method('findForUpdate')->with(2)->willReturn($this->product());
        $this->products->expects(self::once())->method('decrementStock')->with(2, 3)->willReturn(true);
        $this->transactions->expects(self::once())->method('create')->with([
            'user_id' => 7, 'product_id' => 2, 'product_name' => 'Pepsi',
            'quantity' => 3, 'unit_price' => 6.885, 'total_price' => 20.655,
        ])->willReturn(55);

        $receipt = $this->service->purchase(2, 7, 3);

        self::assertSame(55, $receipt['transaction_id']);
        self::assertSame(20.655, $receipt['total_price']);
        self::assertSame(7, $receipt['remaining']);
        self::assertSame(1, $this->commits);
        self::assertSame(0, $this->rollbacks);
    }

    public function testBuyingTheLastItemLeavesZeroStock(): void
    {
        $this->products->method('findForUpdate')->willReturn($this->product(0.5, 1));
        $this->products->method('decrementStock')->willReturn(true);
        $this->transactions->method('create')->willReturn(1);

        $receipt = $this->service->purchase(2, 7, 1);

        self::assertSame(0, $receipt['remaining']);
        self::assertSame(0.5, $receipt['total_price']);
    }

    /** @return array<string, array{0: int}> */
    public static function invalidQuantities(): array
    {
        return ['zero' => [0], 'negative' => [-1], 'above max' => [PurchaseService::MAX_QUANTITY + 1]];
    }

    #[DataProvider('invalidQuantities')]
    public function testRejectsInvalidQuantityWithoutTouchingDatabase(int $qty): void
    {
        $this->products->expects(self::never())->method('findForUpdate');
        $this->transactions->expects(self::never())->method('create');

        try {
            $this->service->purchase(2, 7, $qty);
            self::fail('Expected PurchaseException');
        } catch (PurchaseException $e) {
            self::assertSame(PurchaseException::INVALID_QUANTITY, $e->reason);
        }
        self::assertSame(0, $this->commits + $this->rollbacks);
    }

    public function testUnknownProductRollsBack(): void
    {
        $this->products->method('findForUpdate')->willReturn(null);
        $this->products->expects(self::never())->method('decrementStock');
        $this->transactions->expects(self::never())->method('create');

        try {
            $this->service->purchase(999, 7, 1);
            self::fail('Expected PurchaseException');
        } catch (PurchaseException $e) {
            self::assertSame(PurchaseException::NOT_FOUND, $e->reason);
        }
        self::assertSame(1, $this->rollbacks);
    }

    public function testInsufficientStockRollsBack(): void
    {
        $this->products->method('findForUpdate')->willReturn($this->product(qty: 2));
        $this->products->expects(self::never())->method('decrementStock');
        $this->transactions->expects(self::never())->method('create');

        try {
            $this->service->purchase(2, 7, 3);
            self::fail('Expected PurchaseException');
        } catch (PurchaseException $e) {
            self::assertSame(PurchaseException::OUT_OF_STOCK, $e->reason);
            self::assertStringContainsString('Only 2 left', $e->getMessage());
        }
        self::assertSame(1, $this->rollbacks);
    }

    public function testSoldOutProductCannotBeBought(): void
    {
        $this->products->method('findForUpdate')->willReturn($this->product(qty: 0));

        $this->expectException(PurchaseException::class);
        $this->service->purchase(2, 7, 1);
    }

    public function testConcurrentStockChangeIsDetected(): void
    {
        // Row looked fine, but the guarded UPDATE affected 0 rows (someone else bought it).
        $this->products->method('findForUpdate')->willReturn($this->product(qty: 1));
        $this->products->method('decrementStock')->willReturn(false);
        $this->transactions->expects(self::never())->method('create');

        $this->expectException(PurchaseException::class);
        $this->service->purchase(2, 7, 1);
    }

    public function testFailureWhileLoggingTransactionRollsBack(): void
    {
        $this->products->method('findForUpdate')->willReturn($this->product());
        $this->products->method('decrementStock')->willReturn(true);
        $this->transactions->method('create')->willThrowException(new RuntimeException('DB down'));

        try {
            $this->service->purchase(2, 7, 1);
            self::fail('Expected RuntimeException');
        } catch (RuntimeException $e) {
            self::assertSame('DB down', $e->getMessage());
        }
        self::assertSame(1, $this->rollbacks);
        self::assertSame(0, $this->commits);
    }

    public function testTotalAvoidsFloatingPointErrors(): void
    {
        $this->products->method('findForUpdate')->willReturn(['id' => 1, 'name' => 'Coke', 'price' => 3.99, 'quantity_available' => 100]);
        $this->products->method('decrementStock')->willReturn(true);
        $this->transactions->method('create')->willReturn(1);

        // 3.99 * 3 in plain floats = 11.969999999999999
        self::assertSame(11.97, $this->service->purchase(1, 7, 3)['total_price']);
    }
}
