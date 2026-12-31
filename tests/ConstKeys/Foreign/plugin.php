<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\ConstKeys\ConstKeys;

return new ConstKeys(name: 'constKeys', in: [ForeignLayer::actions]);
