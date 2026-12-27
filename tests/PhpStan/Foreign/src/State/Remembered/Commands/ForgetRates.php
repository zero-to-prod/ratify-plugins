<?php

namespace Acme\Shop\State\Remembered\Commands;

use Illuminate\Support\Facades\Cache;

final readonly class ForgetRates
{
    public function run(): bool
    {
        return Cache::flush();
    }
}
