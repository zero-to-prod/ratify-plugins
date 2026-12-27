<?php

namespace Acme\Fixture\Http\Props;

use Acme\Fixture\Http\Attributes\Page;
use Acme\Fixture\Traits\DataModel;

#[Page]
final readonly class OrderProps
{
    use DataModel;

    public int $id;
}
