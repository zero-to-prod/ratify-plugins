<?php

namespace Acme\Shop\Persistence\Queries;

use Acme\Shop\Persistence\Tables\Order;

final readonly class QueryRule
{
    public function run(string $day): bool
    {
        return Order::query()->whereKey($day)->delete() === 1;
    }
}
