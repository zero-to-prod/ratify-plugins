<?php

use Acme\Shop\Support\Clock;
use Acme\Shop\Support\Document;
use Zerotoprod\RatifyPlugins\ApiCall\ApiCall;
use Tests\PhpStan\Foreign\ForeignLayer;

return new ApiCall(
    calls: [ForeignLayer::calls],
    clients: ['Acme\Shop\Gateways\<Region>\<System>\<System>Gateway'],
    method: 'handle',
    dependencies: [Clock::class],
    results: [Document::class],
);
