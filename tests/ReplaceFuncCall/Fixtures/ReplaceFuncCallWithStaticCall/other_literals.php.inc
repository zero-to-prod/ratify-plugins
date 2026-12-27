<?php

namespace Acme\Actions;

function otherLiterals(float $number, array $list): array
{
    return [in_array(1, $list, true), round($number, -2)];
}

?>
-----
<?php

namespace Acme\Actions;

use Vendor\Lists;
use Vendor\Money;

function otherLiterals(float $number, array $list): array
{
    return [Lists::has($list, 1), Money::hundreds($number)];
}

?>
