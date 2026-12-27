<?php

namespace Acme\Fixture\Actions;

// then: new SortAction()()
class SortAction
{
    public function __construct(private array $items = [2, 1]) {}

    public function __invoke(): array
    {
        sort($this->items);

        return $this->items;
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new SortAction()()
final class SortAction
{
    public function __construct(private array $items = [2, 1]) {}

    public function __invoke(): array
    {
        sort($this->items);

        return $this->items;
    }
}

?>
