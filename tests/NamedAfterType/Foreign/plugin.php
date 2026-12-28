<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\NamedAfterType\NamedAfterType;

return new NamedAfterType(name: 'typeNames', in: [ForeignLayer::naming]);
