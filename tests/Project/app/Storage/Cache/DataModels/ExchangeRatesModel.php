<?php

namespace Acme\Fixture\Storage\Cache\DataModels;

use Acme\Fixture\Traits\DataModel;

final readonly class ExchangeRatesModel
{
    use DataModel;

    /** @var array<string, float> */
    public array $rates;
}
