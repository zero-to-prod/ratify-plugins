<?php

namespace Acme\Shop\Domain\UseCases;

use Acme\Shop\State\NoteKey;

final readonly class ForbiddenStringRule
{
    public function violation(): string
    {
        return 'trace_id'; // report
    }

    public function clean(): string
    {
        return NoteKey::traceId->value;
    }
}
