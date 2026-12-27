<?php

namespace Acme\Shop\Persistence\Commands;

use Acme\Shop\Persistence\Tables\Order;

final readonly class QueryRule
{
    public function run(string $id): bool
    {
        return Order::query()->whereKey($id)->delete() === 1;
    }
}
