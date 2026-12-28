<?php

namespace Acme\Shop\Persistence\Exports;

use Acme\Shop\Persistence\Tables\Invoice;

final readonly class AdapterOutsideActionRule
{
    public function clean(): void
    {
        Invoice::query()->first();
    }
}
