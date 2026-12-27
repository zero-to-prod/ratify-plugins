<?php

namespace Acme\Fixture\Actions;

// then: new RemembersAction()(new \stdClass)
class RemembersAction
{
    /** @var \WeakMap<object, int> */
    private \WeakMap $seen;

    public function __construct()
    {
        $this->seen = new \WeakMap;
    }

    public function __invoke(object $key): void
    {
        $this->seen[$key] = 1;
        unset($this->seen[$key]);
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new RemembersAction()(new \stdClass)
final readonly class RemembersAction
{
    /** @var \WeakMap<object, int> */
    private \WeakMap $seen;

    public function __construct()
    {
        $this->seen = new \WeakMap;
    }

    public function __invoke(object $key): void
    {
        $this->seen[$key] = 1;
        unset($this->seen[$key]);
    }
}

?>
