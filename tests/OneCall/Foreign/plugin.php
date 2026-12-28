<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\OneCall\OneCall;

return new OneCall(['Acme\Shop\Gateways\<Region>\<System>\<System>Gateway' => ['*']], instead: 'Send one request.', name: 'apiCall', in: [ForeignLayer::calls]);
