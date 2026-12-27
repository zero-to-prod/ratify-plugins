<?php

namespace Acme\Fixture\Actions;

// then: new FillAction()()
class FillAction
{
    public function __construct(private array $items = []) {}

    public function __invoke(): array
    {
        $this->fill($this->items);

        return $this->items;
    }

    private function fill(array &$items): void
    {
        $items[] = 1;
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new FillAction()()
final class FillAction
{
    public function __construct(private array $items = []) {}

    public function __invoke(): array
    {
        $this->fill($this->items);

        return $this->items;
    }

    private function fill(array &$items): void
    {
        $items[] = 1;
    }
}

?>
