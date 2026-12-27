<?php

namespace Acme\Fixture\Rules;

final readonly class OrderIsPaidRule
{
    public function __invoke(int $due, int $paid): bool
    {
        return $paid >= $due;
    }
}
