<?php

namespace Acme\Fixture\Actions;

// then: new ExtendingAction()
class LeftAloneAction
{
}

class ExtendingAction extends LeftAloneAction
{
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new ExtendingAction()
class LeftAloneAction
{
}

final class ExtendingAction extends LeftAloneAction
{
}

?>
