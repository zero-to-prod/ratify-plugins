<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\InlineDecision\InlineDecision;

return new InlineDecision(in: [ForeignLayer::actions, ForeignLayer::mappers], asking: ['is_null']);
