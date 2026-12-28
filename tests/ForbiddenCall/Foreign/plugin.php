<?php

use Illuminate\Http\Request;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;
use Tests\PhpStan\Foreign\ForeignLayer;

// The recipe for raw input.
return [
    new ForbiddenCall('input', calls: [Request::class => ['get']], message: 'Take a model of the input.', except: [ForeignLayer::requests]),
    new ForbiddenCall('cookies', calls: [Request::class => ['cookie']], message: 'Take the visit.', minArguments: 1, identifier: 'cookie'),
];
