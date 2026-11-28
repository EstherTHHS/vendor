<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;

final class PurchaseException extends DomainException
{
    public const INVALID_QUANTITY = 'invalid_quantity';
    public const NOT_FOUND        = 'not_found';
    public const OUT_OF_STOCK     = 'out_of_stock';

    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
