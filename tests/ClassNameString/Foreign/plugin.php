<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\ClassNameString\ClassNameString;

return new ClassNameString(name: 'classNames', in: [ForeignLayer::actions]);
