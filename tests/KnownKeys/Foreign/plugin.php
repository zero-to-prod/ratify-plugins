<?php

use Acme\Shop\Support\Field;
use Acme\Shop\Support\Record;
use Zerotoprod\Ratify\Selectors\AnyOf;
use Zerotoprod\Ratify\Selectors\Extending;
use Zerotoprod\Ratify\Selectors\Named;
use Zerotoprod\RatifyPlugins\KnownKeys\KnownKeys;

// A base class here, and a trait in that project.
return new KnownKeys(new AnyOf(new Extending(Record::class), new Named(Record::class)), name: 'sourceKey', attribute: Field::class, attributeProperty: 'key', orPropertyName: false, allowDynamic: true);
