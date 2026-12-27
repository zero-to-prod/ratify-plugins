<?php

namespace Acme\Fixture\Actions;

// then: new WitherAction()()
class WitherAction
{
    public function __construct(private int $count = 0) {}

    public function __invoke(): self
    {
        $clone = clone $this;
        $clone->count = 1;

        return $clone;
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new WitherAction()()
final class WitherAction
{
    public function __construct(private int $count = 0) {}

    public function __invoke(): self
    {
        $clone = clone $this;
        $clone->count = 1;

        return $clone;
    }
}

?>
