<?php

namespace Acme\Fixture\Fixtures\ExpectationArgument\All;

use Acme\Fixture\Enums\CacheKey;

class Recorder
{
    public function shouldReceive(string $method): self { return $this; }

    public function with(mixed ...$args): self { return $this; }
}

function all(Recorder $recorder): void
{
    $recorder->shouldReceive('info')->with(CacheKey::exchangeRates->value, CacheKey::exchangeRates->value);
    $recorder->shouldReceive('info')->with(CacheKey::exchangeRates->value, 'not a case'); // report
}
