<?php

use Zerotoprod\RatifyPlugins\InlineDecision\InlineDecision;
use Tests\PhpStan\Foreign\ForeignLayer;

return new InlineDecision(in: [ForeignLayer::actions, ForeignLayer::mappers], allowedFunctions: ['is_null']);
