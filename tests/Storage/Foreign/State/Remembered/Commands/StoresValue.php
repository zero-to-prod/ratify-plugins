<?php

namespace Acme\Shop\State\Remembered\Commands;

use Acme\Shop\State\RememberedKey;
use Illuminate\Support\Facades\Cache;

final readonly class StoresValue
{
    public function run(): bool
    {
        return Cache::put(RememberedKey::rates->value, ['eur' => 1]);
    }
}
