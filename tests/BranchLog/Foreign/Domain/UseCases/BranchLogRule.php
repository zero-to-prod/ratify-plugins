<?php

namespace Acme\Shop\Domain\UseCases;

use Illuminate\Support\Facades\Log;

final readonly class BranchLogRule
{
    public function run(bool $flag): void
    {
        if ($flag) { // report
            $flag = false;
        }

        if ($flag) {
            Log::info('flag');
        }
    }
}
