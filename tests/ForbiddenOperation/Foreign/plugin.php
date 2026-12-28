<?php

use Acme\Shop\Domain\Types\Stock;
use Zerotoprod\RatifyPlugins\ForbiddenOperation\ForbiddenOperation;

return new ForbiddenOperation('stock', names: '/^stock$/i', operators: ['-', '*'], message: 'Use Stock.', except: [Stock::class]);
