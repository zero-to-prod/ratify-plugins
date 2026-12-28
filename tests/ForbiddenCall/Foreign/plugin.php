<?php

use Illuminate\Http\Request;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;

// The recipe for raw input.
return [
    new ForbiddenCall([Request::class => ['get']], instead: 'Take a model of the input.', name: 'input', except: [ForeignLayer::requests]),
    new ForbiddenCall([Request::class => ['cookie']], instead: 'Take the visit.', name: 'cookies', minArguments: 1, identifier: 'cookie'),
    // The recipe for configuration.
    new ForbiddenCall(['config'], instead: 'Inject it.', name: 'config', except: ['Acme\Shop\Boot']),
];
