<?php

namespace Acme\Shop\Persistence\Commands;

use Acme\Shop\Persistence\Tables\Order;

final readonly class DeleteOrder
{
    public function run(string $id): int
    {
        return Order::query()->whereKey($id)->delete();
    }
}
