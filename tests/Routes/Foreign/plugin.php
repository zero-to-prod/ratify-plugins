<?php

use Acme\Shop\Presentation\Urls\Partner;
use Acme\Shop\Presentation\Urls\Storefront;
use Zerotoprod\RatifyPlugins\Routes\Routes;

return new Routes(
    enums: [Storefront::class => 'link', Partner::class => null],
    action: 'any',
    alsoAllowedCalls: ['middleware'],
    alsoPatternMethods: ['fullUrlIs'],
);
