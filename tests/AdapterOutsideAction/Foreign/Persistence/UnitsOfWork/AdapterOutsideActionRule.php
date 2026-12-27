<?php

namespace Acme\Shop\Persistence\UnitsOfWork;

use Illuminate\Database\Connection;

final readonly class AdapterOutsideActionRule
{
    public function clean(Connection $Connection): void
    {
        $Connection->transaction(fn (): null => null);
    }
}
