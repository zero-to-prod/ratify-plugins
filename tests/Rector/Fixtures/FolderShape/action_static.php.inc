<?php

namespace Acme\Fixture\Actions;

class WithStaticPropertyAction
{
    private static int $count;
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

final class WithStaticPropertyAction
{
    private static int $count;
}

?>
