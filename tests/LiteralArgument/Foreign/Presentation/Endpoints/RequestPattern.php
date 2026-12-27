<?php

namespace Acme\Shop\Presentation\Endpoints;

use Acme\Shop\Presentation\Urls\Storefront;
use Illuminate\Http\Request;

final readonly class RequestPattern
{
    public function violation(Request $Request): bool
    {
        return $Request->fullUrlIs('*/basket');
    }

    public function clean(Request $Request): bool
    {
        return $Request->is(Storefront::basket->value) && $Request->routeIs('basket');
    }
}
