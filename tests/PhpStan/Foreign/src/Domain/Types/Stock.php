<?php

namespace Acme\Shop\Domain\Types;

final readonly class Stock
{
    public function __construct(private int $stock) {}

    public function without(int $sold): self
    {
        return new self($this->stock - $sold);
    }
}
