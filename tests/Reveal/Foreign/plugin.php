<?php

use Acme\Shop\Domain\Types\Phone;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\Reveal\Reveal;

return new Reveal(alsoAllowedIn: [Phone::class => [ForeignLayer::actions]], method: 'expose');
