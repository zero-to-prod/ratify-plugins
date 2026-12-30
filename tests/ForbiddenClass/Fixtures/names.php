<?php

namespace Fixtures\ForbiddenClassNames;

use Illuminate\Support\Facades\DB; // report
use Illuminate\Support\Facades\{Bus, DB as Database}; // report

function run(): void
{
    strlen('x');
    PHP_EOL;
    DB::table('users'); // report
    Database::commit(); // report
    Bus::dispatch(null);
}
