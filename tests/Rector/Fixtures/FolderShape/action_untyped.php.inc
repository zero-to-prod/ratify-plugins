<?php

namespace Acme\Fixture\Actions;

class WithUntypedPropertyAction
{
    private $count;
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

final class WithUntypedPropertyAction
{
    private $count;
}

?>
