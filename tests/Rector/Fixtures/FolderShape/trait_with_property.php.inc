<?php

namespace Acme\Fixture\Counted;

// then: new Counter()
class Counter
{
}

?>
-----
<?php

namespace Acme\Fixture\Counted;

use Tests\Rector\Source\CountsUses;

// then: new Counter()
final class Counter
{
    use CountsUses;
}

?>
