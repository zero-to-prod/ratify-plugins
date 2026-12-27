<?php

namespace Acme\Fixture\Actions;

// then: new RealAction()
abstract class BaseAction
{
}

class RealAction extends BaseAction
{
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new RealAction()
abstract class BaseAction
{
}

final class RealAction extends BaseAction
{
}

?>
