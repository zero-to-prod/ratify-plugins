<?php

use Acme\Shop\Support\Field;
use Zerotoprod\RatifyPlugins\SourceKey\SourceKey;

return new SourceKey(attribute: Field::class, attributeProperty: 'key', dynamicKeys: 'allow');
