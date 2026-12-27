<?php

namespace Acme\Fixture\Storage\Session\DataModels;

use Acme\Fixture\Attributes\Source;
use Acme\Fixture\Sources\Pgsql\Orders;
use Acme\Fixture\Traits\DataModel;

final readonly class PendingOrderModel
{
    use DataModel;

    #[Source(Orders::note)]
    public ?string $note;
}
