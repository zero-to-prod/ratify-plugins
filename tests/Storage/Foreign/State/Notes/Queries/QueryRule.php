<?php

namespace Acme\Shop\State\Notes\Queries;

use Acme\Shop\State\NoteKey;
use Illuminate\Support\Facades\Context;

final readonly class QueryRule
{
    public function run(): bool
    {
        return (bool) Context::pull(NoteKey::traceId->value);
    }
}
