<?php

namespace Acme\Shop\Presentation\Endpoints;

use Acme\Shop\Presentation\Urls\Storefront;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;

final readonly class RoutePath
{
    public function violation(Router $Router): void
    {
        $Router->get('/basket', self::class);
    }

    /** @param  Collection<string, string>  $Collection */
    public function clean(Router $Router, Collection $Collection): void
    {
        $Router->get(Storefront::basket->value, self::class);
        $Collection->get('/basket');
    }
}
