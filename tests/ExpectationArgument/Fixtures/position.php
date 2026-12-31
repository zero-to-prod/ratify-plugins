<?php

namespace Acme\Fixture\Fixtures\ExpectationArgument\Position;

use Acme\Fixture\Enums\CacheKey;

class Recorder
{
    public function shouldReceive(string $method): self { return $this; }

    public function with(mixed ...$args): self { return $this; }
}

function position(Recorder $recorder): void
{
    $recorder->shouldReceive('info')->with(item: CacheKey::exchangeRates->value, message: 'm');
    $recorder->shouldReceive('info')->with(item: 'not a case', message: 'm'); // report
    $recorder->shouldReceive('info')->with(message: 'm');
}
