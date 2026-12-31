<?php

namespace Acme\Fixture\Fixtures\ClassNameString;

use Acme\Fixture\Helpers\Money;

function names(): array
{
    return [
        Money::class,
        'Acme\Fixture\Helpers\Money', // report
        '\Acme\Fixture\Helpers\Money', // report
        'Acme\Fixture\Helpers\Missing',
        'Acme\Fixture',
        'Money',
    ];
}
