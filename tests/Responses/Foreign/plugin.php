<?php

use Acme\Shop\Support\Typed;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\Responses\Responses;

return new Responses(
    in: [ForeignLayer::controllers, ForeignLayer::renderers, __DIR__.'/routes/site.php'],
    models: [ForeignLayer::responses],
    props: [ForeignLayer::props],
    attribute: Typed::class,
    checks: ['untypedBody'],
    unwrap: ['all'],
);
