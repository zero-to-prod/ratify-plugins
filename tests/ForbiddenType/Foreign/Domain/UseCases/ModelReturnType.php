<?php

namespace Acme\Shop\Domain\UseCases;

use Acme\Shop\Persistence\Tables\Invoice;

final readonly class ModelReturnTypeRule
{
    public function violation(): ?Invoice
    {
        return null;
    }

    public function clean(): int
    {
        return 1;
    }
}
