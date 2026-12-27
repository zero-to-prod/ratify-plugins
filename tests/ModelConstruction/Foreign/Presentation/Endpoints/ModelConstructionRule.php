<?php

namespace Acme\Shop\Presentation\Endpoints;

use Acme\Shop\Domain\Types\Money;
use Acme\Shop\Presentation\HeaderInput\Locale;
use Acme\Shop\Presentation\Input\PlaceOrder;
use Acme\Shop\Presentation\Output\Order;
use Illuminate\Http\Request;

final readonly class ModelConstructionRule
{
    public function violation(Request $Request): void
    {
        PlaceOrder::from([]);
        $Locale = Locale::from($Request->header());
        new Order;
    }

    public function clean(Request $Request): void
    {
        $locale = Locale::from($Request->header());
        Order::from($Request->all());
        new Money(1);
    }
}
