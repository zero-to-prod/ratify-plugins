<?php

namespace Acme\Fixture\Actions;

class WithDefaultPropertyAction
{
    private int $count = 0;
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

final class WithDefaultPropertyAction
{
    private int $count = 0;
}

?>
