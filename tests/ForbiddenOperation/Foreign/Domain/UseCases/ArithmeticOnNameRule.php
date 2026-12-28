<?php

namespace Acme\Shop\Domain\UseCases;

final readonly class ArithmeticOnNameRule
{
    public function violation(int $stock, int $sold): int
    {
        return $stock - $sold;
    }

    public function clean(int $stock): int
    {
        return $stock + 1;
    }
}
