<?php

use Acme\Shop\Support\Document;
use Acme\Shop\Support\Record;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\Ratify\Selectors\AnyOf;
use Zerotoprod\Ratify\Selectors\Extending;
use Zerotoprod\Ratify\Selectors\Named;
use Zerotoprod\RatifyPlugins\AllowedType\AllowedType;

return new AllowedType(
    'apiCallReturns',
    builtIn: ['scalar'],
    classes: new AnyOf(new Extending(Record::class), new Named(Document::class)),
    message: 'Return a record.',
    targets: ['return'],
    lists: true,
    in: [ForeignLayer::calls],
);
