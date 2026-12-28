<?php

use Acme\Shop\Support\Document;
use Acme\Shop\Support\Record;
use Tests\PhpStan\Foreign\ForeignLayer;
use Zerotoprod\Ratify\Selectors\AnyOf;
use Zerotoprod\Ratify\Selectors\Extending;
use Zerotoprod\Ratify\Selectors\Named;
use Zerotoprod\RatifyPlugins\AllowedType\AllowedType;

return new AllowedType(
    ['scalar', new AnyOf(new Extending(Record::class), new Named(Document::class))],
    instead: 'Return a record.',
    name: 'apiCallReturns',
    in: [ForeignLayer::calls],
    targets: ['return'],
    lists: true,
);
