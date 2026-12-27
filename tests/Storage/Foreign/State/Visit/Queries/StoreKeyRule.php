<?php

namespace Acme\Shop\State\Visit\Queries;

use Illuminate\Support\Facades\Session;

final readonly class StoreKeyRule
{
    public function run(): bool
    {
        return Session::has('basket');
    }
}
