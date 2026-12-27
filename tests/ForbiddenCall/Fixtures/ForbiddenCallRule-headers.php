<?php

namespace Fixtures\HeaderInputRule;

use Illuminate\Http\Request;

function headers(Request $Request): void
{
    $Request->header('a'); // report
    $Request->bearerToken(); // report
    request()->hasHeader('a'); // report
    $Request->header(...); // report
    $Request->header();
}
