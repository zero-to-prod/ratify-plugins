<?php

namespace Acme\Fixture\Actions;

// then: new DynamicAction()
#[\AllowDynamicProperties]
class DynamicAction
{
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new DynamicAction()
#[\AllowDynamicProperties]
final class DynamicAction
{
}

?>
