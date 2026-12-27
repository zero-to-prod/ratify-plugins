<?php

use Acme\Shop\Support\Printer;
use Zerotoprod\RatifyPlugins\AdapterOutsideAction\AdapterOutsideAction;
use Tests\PhpStan\Foreign\ForeignLayer;

return new AdapterOutsideAction(
    // Its tables do not reach the database by themselves, and a folder that is no layer does.
    queriesAllowedIn: [ForeignLayer::databaseRead, ForeignLayer::databaseWrite, 'Acme\Shop\Persistence\Exports'],
    alsoOutside: [Printer::class],
    alsoFunctions: ['readline'],
    alsoConfiguring: [Printer::class => ['choose']],
);
