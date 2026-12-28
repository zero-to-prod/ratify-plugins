<?php

use Acme\Shop\Domain\Types\Phone;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\ForbiddenCall\ForbiddenCall;

// The recipe for sensitive data, of a project that opens a value with expose().
return [
    new ForbiddenCall(['Acme\Shop\Domain\Types' => ['expose'], SensitiveParameterValue::class => ['getValue'], Phone::class => ['!*']], instead: 'Pass the value on.', name: 'reveal', except: [ForeignLayer::values, ForeignLayer::integrations]),
    new ForbiddenCall([Phone::class => ['expose']], instead: 'Pass the value on.', name: 'revealPhone', except: [ForeignLayer::values, ForeignLayer::integrations, ForeignLayer::actions]),
];
