<?php

namespace Acme\Fixture\Actions;

// then: $action = new DestructuringAction(); $action(); $action()
class DestructuringAction
{
    private int $a;

    private int $b;

    public function __invoke(): int
    {
        [$this->a, $this->b] = [3, 4];

        return $this->a + $this->b;
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: $action = new DestructuringAction(); $action(); $action()
final class DestructuringAction
{
    private int $a;

    private int $b;

    public function __invoke(): int
    {
        [$this->a, $this->b] = [3, 4];

        return $this->a + $this->b;
    }
}

?>
