<?php

namespace Acme\Shop\Presentation\Endpoints;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final readonly class ForbiddenCallRule
{
    public function violation(Request $Request): void
    {
        $Request->get('sku');
        $Request->cookie('basket');
    }

    /** @param  Collection<string, string>  $Collection */
    public function clean(Request $Request, Collection $Collection): void
    {
        $Request->cookie();
        $Request->input('sku');
        $Collection->get('sku');
    }
}
