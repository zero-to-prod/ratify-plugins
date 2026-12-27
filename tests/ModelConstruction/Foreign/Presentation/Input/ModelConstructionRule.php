<?php

namespace Acme\Shop\Presentation\Input;

// Clean, as this is the class that may build one.
final readonly class ModelConstructionRule
{
    public function clean(): PlaceOrder
    {
        return PlaceOrder::from([]);
    }
}
