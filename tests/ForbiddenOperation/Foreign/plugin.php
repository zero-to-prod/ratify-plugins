<?php

use Acme\Shop\Domain\Types\Stock;
use Zerotoprod\RatifyPlugins\ForbiddenOperation\ForbiddenOperation;

return new ForbiddenOperation(['-', '*'], namesMatching: '/^stock$/i', instead: 'Use Stock.', name: 'stock', except: [Stock::class]);
