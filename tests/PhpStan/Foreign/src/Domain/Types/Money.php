<?php

namespace Acme\Shop\Domain\Types;

final readonly class Money
{
    public function __construct(public int $price) {}
}
