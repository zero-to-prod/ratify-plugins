<?php

namespace Acme\Fixture\Actions;

class UntypedPromotedAction
{
    public function __construct(private $count) {}
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

final class UntypedPromotedAction
{
    public function __construct(private $count) {}
}

?>
