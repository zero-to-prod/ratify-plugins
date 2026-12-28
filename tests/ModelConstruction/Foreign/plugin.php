<?php

use Illuminate\Http\Request;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\EveryArgument\BeResultOf;
use Zerotoprod\RatifyPlugins\EveryArgument\EveryArgument;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;

// The recipe for building a model.
return [
    new ForbiddenCall(['Acme\Shop\Presentation\Input' => ['from', '__construct']], instead: 'Input is filled in by the framework.', name: 'builtInput', except: [ForeignLayer::requests], identifier: 'input'),
    new EveryArgument(['Acme\Shop\Presentation\HeaderInput' => ['from' => 0]], must: new BeResultOf([Request::class => ['header']]), instead: 'Build it from $request->header().', name: 'headerInput'),
    new ForbiddenCall(['Acme\Shop\Presentation\Output' => ['__construct']], instead: 'Use from().', name: 'output'),
];
