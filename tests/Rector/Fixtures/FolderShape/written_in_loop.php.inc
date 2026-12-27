<?php

namespace Acme\Fixture\Actions;

// then: new LoopAction()
class LoopAction
{
    private array $items;

    public function __construct()
    {
        $this->items = [];

        foreach ([1, 2] as $item) {
            $this->items[] = $item;
        }
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new LoopAction()
final class LoopAction
{
    private array $items;

    public function __construct()
    {
        $this->items = [];

        foreach ([1, 2] as $item) {
            $this->items[] = $item;
        }
    }
}

?>
