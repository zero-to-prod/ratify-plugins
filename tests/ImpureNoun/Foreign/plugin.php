<?php

use Acme\Shop\Support\Clock;
use Zerotoprod\RatifyPlugins\ImpureNoun\ImpureNoun;
use Tests\PhpStan\Foreign\ForeignLayer;

return new ImpureNoun(
    alsoPure: [Clock::class],
    alsoPureLayers: [ForeignLayer::validators],
    alsoImpureMethods: ['print'],
    alsoImpureFunctions: ['gethostname'],
);
