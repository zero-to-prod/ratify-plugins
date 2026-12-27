<?php

namespace Acme\Fixture\Actions;

// then: new HoldsClassAction()()
class HoldsClassAction
{
    public function __construct(private int $count = 0) {}

    public function __invoke(): object
    {
        return new class
        {
            public int $count = 0;

            public function count(): void
            {
                $this->count++;
            }
        };
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new HoldsClassAction()()
final readonly class HoldsClassAction
{
    public function __construct(private int $count = 0) {}

    public function __invoke(): object
    {
        return new class
        {
            public int $count = 0;

            public function count(): void
            {
                $this->count++;
            }
        };
    }
}

?>
