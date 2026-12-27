<?php

namespace Fixtures\QueryReturns\Read;

use Acme\Fixture\Models\Order;

class SumQuery
{
    public function __invoke(): float
    {
        return Order::query()->sum('revision');
    }
}

class UrlQuery
{
    public function __invoke(string $id): string
    {
        return Order::query()->whereKey($id)->value('note');
    }
}

class CountQuery
{
    public function __invoke(): int // report
    {
        return Order::query()->count();
    }
}
