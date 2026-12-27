<?php

namespace Acme\Fixture\Actions;

class MissingTraitAction
{
    public string $name;
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

use Vendor\Missing\Helps;

class MissingTraitAction
{
    use Helps;
    public string $name;
}

?>
