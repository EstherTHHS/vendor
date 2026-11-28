<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testPassesValidData(): void
    {
        self::assertSame([], Validator::make(
            ['name' => 'Coke', 'price' => '3.99', 'qty' => '0'],
            ['name' => 'required|string', 'price' => 'required|numeric|positive', 'qty' => 'required|integer|min:0']
        ));
    }

    public function testReportsOnlyFirstErrorPerField(): void
    {
        $errors = Validator::make(['price' => ''], ['price' => 'required|numeric|positive']);
        self::assertSame(['price' => 'Price is required.'], $errors);
    }

    public function testOptionalFieldsSkipOtherRulesWhenEmpty(): void
    {
        self::assertSame([], Validator::make([], ['note' => 'string|maxlen:5']));
    }

    public function testCustomLabels(): void
    {
        $errors = Validator::make(['quantity_available' => '-1'], ['quantity_available' => 'min:0'], ['quantity_available' => 'Stock']);
        self::assertSame('Stock must be at least 0.', $errors['quantity_available']);
    }

    public function testRules(): void
    {
        self::assertArrayHasKey('a', Validator::make(['a' => 'x'], ['a' => 'numeric']));
        self::assertArrayHasKey('a', Validator::make(['a' => '2.5'], ['a' => 'integer']));
        self::assertArrayHasKey('a', Validator::make(['a' => '0'], ['a' => 'positive']));
        self::assertArrayHasKey('a', Validator::make(['a' => '11'], ['a' => 'max:10']));
        self::assertArrayHasKey('a', Validator::make(['a' => 'abcdef'], ['a' => 'maxlen:5']));
        self::assertArrayHasKey('a', Validator::make(['a' => '1.2345'], ['a' => 'decimals:3']));
        self::assertArrayHasKey('a', Validator::make(['a' => 5], ['a' => 'string']));
        self::assertSame([], Validator::make(['a' => '6.885'], ['a' => 'decimals:3']));
    }
}
