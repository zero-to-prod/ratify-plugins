<?php

namespace Fixtures\NoRequestPatternLiteralRule;

use Acme\Fixture\Routes\Api;
use Acme\Fixture\Routes\Web;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Request as RequestFacade;
use PhpToken;

function patterns(Request $Request, ?Request $Nullable, PhpToken $PhpToken, string $id): void
{
    $Request->is('p/*'); // report
    $Request->is(Api::prefix.'/orders/*'); // report
    $Request->is("p/$id"); // report
    $Request->is(Web::checkout->pattern(), 'p/*'); // report
    $Nullable?->is('p/*'); // report
    request()->is('p/*'); // report
    RequestFacade::is('p/*'); // report
    \Request::is('p/*'); // report
    $Request->is(Web::orderPattern->pattern());
    $Request->is(Api::anyPattern('/orders'));
    $Request->isMethod('GET');
    $PhpToken->is('if');
}
