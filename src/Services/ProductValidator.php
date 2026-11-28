<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Repositories\ProductRepositoryInterface;

/**
 * Product input rules shared by the web controller and the REST API (task 12).
 */
final class ProductValidator
{
    public function __construct(private readonly ProductRepositoryInterface $products)
    {
    }

    /**
     * @param array<string, mixed> $input
     * @return array{0: array<string,string>, 1: array{name:string,price:string,quantity_available:int}} [errors, cleanData]
     */
    public function validate(array $input, ?int $exceptId = null): array
    {
        $errors = Validator::make($input, [
            'name'               => 'required|string|maxlen:100',
            'price'              => 'required|numeric|positive|decimals:3|max:9999999',
            'quantity_available' => 'required|integer|min:0|max:4294967295',
        ], [
            'quantity_available' => 'Quantity available',
        ]);

        $name = trim((string) ($input['name'] ?? ''));
        if (!isset($errors['name']) && $this->products->nameExists($name, $exceptId)) {
            $errors['name'] = 'A product with this name already exists.';
        }

        $clean = [
            'name'               => $name,
            'price'              => trim((string) ($input['price'] ?? '')),
            'quantity_available' => (int) ($input['quantity_available'] ?? 0),
        ];
        return [$errors, $clean];
    }
}
