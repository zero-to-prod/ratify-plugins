<?php

namespace Acme\Fixture\Http\Headers;

use Acme\Fixture\Traits\DataModel;

final readonly class OrderHeader
{
    use DataModel;

    public string $locale;
}
