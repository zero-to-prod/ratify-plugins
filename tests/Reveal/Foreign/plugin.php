<?php

use Acme\Shop\Domain\Types\Phone;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;

// The recipe for sensitive data, of a project that opens a value with expose().
return [
    new ForbiddenCall('reveal', calls: ['Acme\Shop\Domain\Types' => ['expose'], SensitiveParameterValue::class => ['getValue'], Phone::class => ['!*']], message: 'Pass the value on.', except: [ForeignLayer::values, ForeignLayer::integrations]),
    new ForbiddenCall('revealPhone', calls: [Phone::class => ['expose']], message: 'Pass the value on.', except: [ForeignLayer::values, ForeignLayer::integrations, ForeignLayer::actions]),
];
