<?php

declare(strict_types=1);

namespace App\Services;

interface PurchaseServiceInterface
{
    /**
     * Buy $quantity units of a product for a user: decrements stock and logs a transaction atomically.
     *
     * @return array{transaction_id:int,product_id:int,product_name:string,quantity:int,unit_price:float,total_price:float,remaining:int}
     * @throws PurchaseException
     */
    public function purchase(int $productId, int $userId, int $quantity): array;
}
