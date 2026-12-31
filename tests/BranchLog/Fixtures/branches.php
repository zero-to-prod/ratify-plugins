<?php

namespace Acme\Fixture\Fixtures\BranchLog;

use Illuminate\Support\Facades\Log;

function branches(bool $a, bool $b): void
{
    if ($a) {
        Log::info('a');
    } elseif ($b) { // report
        $a = false;
    } else { // report
    }

    if ($a) { // report
        return;
    }

    if ($a) {
        logger()->info('a');
    }
}
