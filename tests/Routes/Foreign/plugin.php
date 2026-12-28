<?php

use Acme\Shop\Presentation\Urls\Partner;
use Acme\Shop\Presentation\Urls\Storefront;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\Laravel\Routes\Routes;

return new Routes(
    enums: [Storefront::class => 'link', Partner::class => null],
    controllers: [ForeignLayer::controllers],
    closures: true,
    methods: true,
    calls: [...Routes::reads, 'middleware'],
    patterns: ['is', 'fullUrlIs'],
);
