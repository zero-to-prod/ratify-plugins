<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\ForbiddenString\ForbiddenString;

return new ForbiddenString(
    strings: ['trace_id'],
    instead: 'Use a case of NoteKey.',
    name: 'forbiddenString',
    in: [ForeignLayer::actions],
);
