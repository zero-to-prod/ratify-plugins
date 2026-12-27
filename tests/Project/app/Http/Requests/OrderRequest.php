<?php

namespace Acme\Fixture\Http\Requests;

use Acme\Fixture\Traits\DataModel;

final readonly class OrderRequest
{
    use DataModel;

    public int $id;
}
