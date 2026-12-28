<?php

use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\RatifyPlugins\Laravel\Responses\Responses;

return new Responses(
    in: [ForeignLayer::controllers, ForeignLayer::renderers, __DIR__.'/routes/site.php'],
    models: [ForeignLayer::responses],
    headers: false,
);
