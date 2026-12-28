<?php

use Illuminate\Http\Request;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\CallArgument\BeResultOf;
use Zerotoprod\RatifyPlugins\CallArgument\CallArgument;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;

// The recipe for building a model.
return [
    new ForbiddenCall('builtInput', calls: ['Acme\Shop\Presentation\Input' => ['from', '__construct']], message: 'Input is filled in by the framework.', except: [ForeignLayer::requests], identifier: 'input'),
    new CallArgument('headerInput', calls: ['Acme\Shop\Presentation\HeaderInput' => ['from' => 0]], must: new BeResultOf([Request::class => ['header']]), message: 'Build it from $request->header().'),
    new ForbiddenCall('output', calls: ['Acme\Shop\Presentation\Output' => ['__construct']], message: 'Use from().'),
];
