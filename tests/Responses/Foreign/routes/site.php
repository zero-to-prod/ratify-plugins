<?php

use Acme\Shop\Presentation\Output\Order;

// ResponseBodyRule, in a file that registers routes.
return [
    fn (array $body) => response()->json($body),
    fn (Order $Order) => response()->json($Order),
];
