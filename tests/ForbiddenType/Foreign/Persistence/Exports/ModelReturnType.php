<?php

namespace Acme\Shop\Persistence\Exports;

use Acme\Shop\Persistence\Tables\Invoice;

final readonly class ModelReturnTypeRule
{
    public function clean(): ?Invoice
    {
        return null;
    }
}
