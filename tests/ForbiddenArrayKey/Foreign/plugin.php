<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\ForbiddenArrayKey\ForbiddenArrayKey;

return new ForbiddenArrayKey(
    in: [ForeignLayer::actions],
    name: 'sourceKeys',
    builders: [],
    returns: true,
    access: false,
);
