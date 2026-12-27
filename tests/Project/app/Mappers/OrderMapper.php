<?php

namespace Acme\Fixture\Mappers;

use Acme\Fixture\Http\Props\OrderProps;
use Acme\Fixture\Storage\DB\Pgsql\Models\OrderModel;

final readonly class OrderMapper
{
    public function __invoke(OrderModel $OrderModel): OrderProps
    {
        return OrderProps::from(['id' => $OrderModel->id]);
    }
}
