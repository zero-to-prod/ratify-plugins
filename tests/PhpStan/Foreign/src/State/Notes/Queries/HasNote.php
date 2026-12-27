<?php

namespace Acme\Shop\State\Notes\Queries;

use Acme\Shop\State\NoteKey;
use Illuminate\Support\Facades\Context;

final readonly class HasNote
{
    public function run(): bool
    {
        return Context::has(NoteKey::traceId->value);
    }
}
