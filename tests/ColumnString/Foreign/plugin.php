<?php

use Acme\Shop\Support\Stored;
use Zerotoprod\RatifyPlugins\Laravel\ColumnString\ColumnString;

return new ColumnString(paths: ['src/Persistence/Columns/*.php'], attribute: Stored::class, ignoredColumns: ['note']);
