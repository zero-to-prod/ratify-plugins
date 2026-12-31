<?php

namespace Acme\Fixture\Fixtures\ExpectationArgument\Fix;

use Acme\Fixture\Enums\CacheKey;

class Recorder
{
    public function shouldReceive(string $method): self { return $this; }

    public function with(mixed ...$args): self { return $this; }
}

function fix(Recorder $recorder): void
{
    $recorder->shouldReceive('info')->with(CacheKey::exchangeRates->value);
    $recorder->shouldReceive('info')->with('exchange_rates'); // report
}
