<?php

namespace Acme\Fixture\Storage\DB\Pgsql\Models;

use Acme\Fixture\Attributes\Source;
use Acme\Fixture\Sources\Pgsql\Orders;
use Acme\Fixture\Traits\DataModel;

final readonly class OrderModel
{
    use DataModel;

    #[Source(Orders::id)]
    public int $id;

    #[Source(Orders::note)]
    public ?string $note;

    #[Source(Orders::revision)]
    public int $revision;
}
