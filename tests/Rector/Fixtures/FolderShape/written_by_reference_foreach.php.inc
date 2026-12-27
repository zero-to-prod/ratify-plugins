<?php

namespace Acme\Fixture\Actions;

// then: new ReferenceForeachAction()()
class ReferenceForeachAction
{
    public function __construct(private array $items = [1, 2]) {}

    public function __invoke(): void
    {
        foreach ($this->items as &$item) {
            $item++;
        }
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new ReferenceForeachAction()()
final class ReferenceForeachAction
{
    public function __construct(private array $items = [1, 2]) {}

    public function __invoke(): void
    {
        foreach ($this->items as &$item) {
            $item++;
        }
    }
}

?>
