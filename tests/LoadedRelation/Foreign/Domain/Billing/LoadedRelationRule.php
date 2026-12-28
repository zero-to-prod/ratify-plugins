<?php

namespace Acme\Shop\Domain\Billing;

use Acme\Shop\Persistence\Tables\Invoice;

final readonly class LoadedRelationRule
{
    public function violation(): void
    {
        (new Invoice)->order;
    }
}
