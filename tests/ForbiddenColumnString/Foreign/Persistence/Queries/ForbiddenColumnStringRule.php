<?php

namespace Acme\Shop\Persistence\Queries;

use Acme\Shop\Persistence\Columns\OrderColumn;
use Acme\Shop\Persistence\Tables\Order;

final readonly class ForbiddenColumnStringRule
{
    public function run(string $day): bool
    {
        return Order::query()
            ->where(OrderColumn::placedOn->value, $day)
            ->where('note', $day)
            ->where('placedOn', $day)
            ->where('newest_first', $day)
            ->where('placed_on', $day)
            ->exists();
    }
}
