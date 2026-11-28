<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\TransactionManagerInterface;
use App\Repositories\ProductRepositoryInterface;
use App\Repositories\TransactionRepositoryInterface;

final class PurchaseService implements PurchaseServiceInterface
{
    public const MAX_QUANTITY = 100;

    public function __construct(
        private readonly TransactionManagerInterface $tx,
        private readonly ProductRepositoryInterface $products,
        private readonly TransactionRepositoryInterface $transactions,
    ) {
    }

    public function purchase(int $productId, int $userId, int $quantity): array
    {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new PurchaseException(
                PurchaseException::INVALID_QUANTITY,
                'Quantity must be between 1 and ' . self::MAX_QUANTITY . '.'
            );
        }

        return $this->tx->transaction(function () use ($productId, $userId, $quantity): array {
            // Row lock prevents two buyers taking the last item at the same time.
            $product = $this->products->findForUpdate($productId);
            if ($product === null) {
                throw new PurchaseException(PurchaseException::NOT_FOUND, 'Product not found.');
            }
            if ($product['quantity_available'] < $quantity) {
                throw new PurchaseException(
                    PurchaseException::OUT_OF_STOCK,
                    sprintf('Not enough stock for %s. Only %d left.', $product['name'], $product['quantity_available'])
                );
            }
            if (!$this->products->decrementStock($productId, $quantity)) {
                throw new PurchaseException(PurchaseException::OUT_OF_STOCK, 'Not enough stock.');
            }

            $unitPrice = (float) $product['price'];
            // Compute in thousandths of a dollar to avoid float rounding (e.g. 6.885 * 3).
            $total = (int) round($unitPrice * 1000) * $quantity / 1000;

            $transactionId = $this->transactions->create([
                'user_id'      => $userId,
                'product_id'   => $productId,
                'product_name' => (string) $product['name'],
                'quantity'     => $quantity,
                'unit_price'   => $unitPrice,
                'total_price'  => $total,
            ]);

            return [
                'transaction_id' => $transactionId,
                'product_id'     => $productId,
                'product_name'   => (string) $product['name'],
                'quantity'       => $quantity,
                'unit_price'     => $unitPrice,
                'total_price'    => $total,
                'remaining'      => $product['quantity_available'] - $quantity,
            ];
        });
    }
}
