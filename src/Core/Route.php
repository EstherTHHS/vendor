<?php

declare(strict_types=1);

namespace App\Core;

use Attribute;

/**
 * Attribute routing: #[Route('/products/{id}-{slug}/purchase', methods: ['GET'], name: 'products.purchase')]
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final class Route
{
    /** @var list<string> */
    public readonly array $methods;

    /**
     * @param string|list<string> $methods
     * @param list<string> $middleware
     */
    public function __construct(
        public readonly string $path,
        string|array $methods = 'GET',
        public readonly ?string $name = null,
        public readonly array $middleware = [],
    ) {
        $this->methods = array_map('strtoupper', (array) $methods);
    }
}
