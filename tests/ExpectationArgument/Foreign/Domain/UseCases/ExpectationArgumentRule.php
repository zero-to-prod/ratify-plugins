<?php

namespace Acme\Shop\Domain\UseCases;

use Acme\Shop\State\NoteKey;

final class Recorder
{
    public function shouldReceive(string $method): self { return $this; }

    public function only(): self { return $this; }

    public function with(mixed ...$args): self { return $this; }
}

final readonly class ExpectationArgumentRule
{
    public function run(Recorder $recorder): void
    {
        $recorder->shouldReceive('info')->with('message', NoteKey::traceId->value);
        $recorder->shouldReceive('info')->with('message', 'not a case');
        $recorder->only()->with('message', 'not a case');
        $recorder->shouldReceive('info')->with('only one');
    }
}
