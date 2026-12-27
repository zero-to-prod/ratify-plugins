<?php

use Acme\Shop\Support\Stored;
use Zerotoprod\RatifyPlugins\ColumnString\ColumnString;

return new ColumnString(paths: ['src/Persistence/Columns/*.php'], attribute: Stored::class, tableName: 'attribute', ignoredColumns: ['note']);
