<?php

namespace Acme\Fixture\Storage\DB\Pgsql\Read;

use Acme\Fixture\Models\Order;
use Acme\Fixture\Storage\DB\Pgsql\Models\OrderModel;

final readonly class FindOrderQuery
{
    public function __invoke(int $id): OrderModel
    {
        return OrderModel::of(Order::query()->findOrFail($id));
    }
}
