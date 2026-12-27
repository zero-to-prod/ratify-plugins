<?php

namespace Acme\Shop\Presentation\Endpoints;

use Acme\Shop\Domain\Types\Money;
use Acme\Shop\Presentation\Urls\Partner;
use Acme\Shop\Presentation\Urls\Printed;
use Acme\Shop\Presentation\Urls\Storefront;
use Illuminate\Support\Facades\Route;

final readonly class RouteRegistrationRule
{
    public function violation(): void
    {
        Route::get(Printed::leaflet->value, self::class);
        Route::get(Storefront::basket->value, [Money::class, 'violation']);
        Route::fallback(self::class);
    }

    public function clean(): void
    {
        Route::get(Storefront::basket->value, RouteRegistrationRule::class);
        Route::post(Partner::orders->value, [RouteRegistrationRule::class, 'clean']);
        Route::middleware('web');
        Route::has('basket');
    }
}
