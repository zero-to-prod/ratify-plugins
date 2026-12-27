<?php

namespace Acme\Fixture\Actions;

use Tests\Rector\Source\WritesName;

// then: new TraitAction()->rename("b")
class TraitAction
{
    use WritesName;

    public function __construct(private string $name = 'a') {}
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

use Tests\Rector\Source\WritesName;

// then: new TraitAction()->rename("b")
final class TraitAction
{
    use WritesName;

    public function __construct(private string $name = 'a') {}
}

?>
