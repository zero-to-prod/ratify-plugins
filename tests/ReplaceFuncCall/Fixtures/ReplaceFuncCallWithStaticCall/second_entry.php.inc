<?php

namespace Acme\Actions;

function secondEntry(string $name): bool
{
    return str_ends_with($name, '#');
}

?>
-----
<?php

namespace Acme\Actions;

use Vendor\Anchor;

function secondEntry(string $name): bool
{
    return Anchor::isEmpty($name);
}

?>
