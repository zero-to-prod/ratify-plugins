<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\ForbiddenDecision\ForbiddenDecision;

return new ForbiddenDecision(in: [ForeignLayer::actions, ForeignLayer::mappers], asking: ['is_null']);
