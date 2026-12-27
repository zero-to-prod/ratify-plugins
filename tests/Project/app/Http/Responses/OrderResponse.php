<?php

namespace Acme\Fixture\Http\Responses;

use Acme\Fixture\Traits\DataModel;

final readonly class OrderResponse
{
    use DataModel;

    public int $id;
}
