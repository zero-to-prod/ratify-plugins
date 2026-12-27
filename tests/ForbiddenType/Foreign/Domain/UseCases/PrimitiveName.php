<?php

namespace Acme\Shop\Domain\UseCases;

use Acme\Shop\Domain\Types\Money;

final readonly class PrimitiveNameRule
{
    public function violation(int $unitPrice): void {}

    public function clean(Money $price, string $priceLabel, string $price2): void {}
}
