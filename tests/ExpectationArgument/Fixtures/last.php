<?php

namespace Acme\Fixture\Fixtures\ExpectationArgument\Last;

use Acme\Fixture\Enums\CacheKey;

class Recorder
{
    public function shouldReceive(string $method): self { return $this; }

    public function shouldHaveReceived(string $method): self { return $this; }

    public function only(): self { return $this; }

    public function with(mixed ...$args): self { return $this; }
}

function last(Recorder $recorder): void
{
    $recorder->shouldReceive('info')->with('message', CacheKey::exchangeRates->value);
    $recorder->shouldReceive('info')->with('message', 'not a case'); // report
    $recorder->shouldHaveReceived('info')->with('message', 'not a case'); // report
    $recorder->only()->with('message', 'not a case');
    $recorder->shouldReceive('info')->with('only one');
    $recorder->shouldReceive('info')->with();
}
