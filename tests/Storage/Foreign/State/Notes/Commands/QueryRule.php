<?php

namespace Acme\Shop\State\Notes\Commands;

use Acme\Shop\State\NoteKey;
use Illuminate\Support\Facades\Context;

final readonly class QueryRule
{
    public function __invoke(string $id): void
    {
        Context::add(NoteKey::traceId->value, $id);
    }
}
