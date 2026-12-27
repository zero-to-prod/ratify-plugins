<?php

namespace Acme\Tests;

use Acme\Shop\State\RememberedKey;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

// The keys of the session are checked in its queries alone. A test is not in the application, so it may reach a store.
final readonly class StoreKeyRule
{
    public function violation(): void
    {
        Cache::has('rates');
    }

    public function clean(): void
    {
        Cache::flush();
        Cache::has(RememberedKey::rates->value);
        Session::has('basket');
    }
}
