<?php

namespace Acme\Shop\State\Notes\Queries;

use Illuminate\Support\Facades\Context;

final readonly class StoreKeyRule
{
    public function run(): bool
    {
        return Context::has('trace_id');
    }
}
