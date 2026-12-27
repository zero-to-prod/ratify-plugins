<?php

namespace Acme\Fixture\Storage\DB\Pgsql\Write;

use Acme\Fixture\Models\Order;

final readonly class CancelOrderQuery
{
    public function __invoke(int $id): bool
    {
        return Order::query()->whereKey($id)->delete() === 1;
    }
}
