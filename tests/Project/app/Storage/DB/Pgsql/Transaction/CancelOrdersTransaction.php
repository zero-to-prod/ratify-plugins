<?php

namespace Acme\Fixture\Storage\DB\Pgsql\Transaction;

use Acme\Fixture\Storage\DB\Pgsql\Write\CancelOrderQuery;
use Illuminate\Database\Connection;

final readonly class CancelOrdersTransaction
{
    public function __construct(private Connection $Connection, private CancelOrderQuery $CancelOrderQuery) {}

    /** @param  list<int>  $ids */
    public function __invoke(array $ids): bool
    {
        return $this->Connection->transaction(fn (): bool => array_all($ids, fn (int $id): bool => ($this->CancelOrderQuery)($id)));
    }
}
