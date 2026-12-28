<?php

use Acme\Shop\Support\Stored;
use Zerotoprod\RatifyPlugins\Laravel\ForbiddenColumnString\ForbiddenColumnString;

return new ForbiddenColumnString(paths: ['src/Persistence/Columns/*.php'], attribute: Stored::class, ignoredColumns: ['note']);
