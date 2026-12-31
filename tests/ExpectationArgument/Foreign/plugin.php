<?php

use Acme\Shop\State\NoteKey;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\EveryArgument\BeCaseOf;
use Zerotoprod\RatifyPlugins\ExpectationArgument\ExpectationArgument;

return new ExpectationArgument(
    must: new BeCaseOf([NoteKey::class]),
    instead: 'Pass a case of NoteKey.',
    name: 'expectationCase',
    in: [ForeignLayer::actions],
    position: 'last',
    minArguments: 2,
);
