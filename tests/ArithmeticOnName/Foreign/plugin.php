<?php

use Acme\Shop\Domain\Types\Stock;
use Zerotoprod\RatifyPlugins\ArithmeticOnName\ArithmeticOnName;

return new ArithmeticOnName('stock', names: '/^stock$/i', use: [Stock::class], operators: ['-', '*'], operand: 'any');
