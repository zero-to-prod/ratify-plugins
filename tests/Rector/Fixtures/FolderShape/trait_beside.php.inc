<?php

namespace Acme\Fixture\Traits;

use function strlen;

// then: new BesideTrait()
class BesideTrait
{
    public string $name;
}

?>
-----
<?php

namespace Acme\Fixture\Traits;

use function strlen;

// then: new BesideTrait()
final readonly class BesideTrait
{
    use DataModel;
    public string $name;
}

?>
