<?php

namespace Fixtures\RequestInputRule;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Request as RequestFacade;

function input(Request $Request, ?Request $Nullable, Collection $Collection, Request|Collection $Either): void
{
    $Request->input('a'); // report
    $Request->INPUT('a'); // report
    $Nullable?->input('a'); // report
    request()->boolean('a'); // report
    $Request->all(); // report
    $Request->get('a'); // report
    $Request->json(); // report
    $Request->input(...); // report
    RequestFacade::input('a'); // report
    \Request::input('a'); // report
    $Either->get('a'); // report
    $Request->path();
    $Request->path(...);
    $Collection->has('a');
}
