<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\OneCall\OneCall;

return new OneCall('apiCall', calls: ['Acme\Shop\Gateways\<Region>\<System>\<System>Gateway' => ['*']], in: [ForeignLayer::calls], message: 'Send one request.');
