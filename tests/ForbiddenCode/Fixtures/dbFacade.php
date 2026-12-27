<?php

namespace Fixtures\ForbiddenClassRule;

use Illuminate\Support\Facades\DB; // report
use Illuminate\Support\Str;
use Illuminate\Support\Facades\{Bus,
    DB as Database}; // report

function facade(): void
{
    DB::table('users'); // report
    \DB::commit(); // report
    Str::uuid();
    Database::commit(); // report
    Models\DB::table('users');
    DB();
    new class {};
}
