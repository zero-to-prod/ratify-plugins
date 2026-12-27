<?php

namespace Acme\Shop\Persistence\Queries;

use Acme\Shop\Persistence\Tables\Order;

// Clean for QueryRule, as `readReturns` has int.
final readonly class CountOrders
{
    public function run(): int
    {
        return Order::query()->count();
    }
}
