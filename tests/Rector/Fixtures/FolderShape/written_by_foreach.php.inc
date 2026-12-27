<?php

namespace Acme\Fixture\Actions;

// then: new ForeachAction()()
class ForeachAction
{
    private int $last;

    public function __invoke(): int
    {
        foreach ([1, 2] as $this->last) {
        }

        return $this->last;
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new ForeachAction()()
final class ForeachAction
{
    private int $last;

    public function __invoke(): int
    {
        foreach ([1, 2] as $this->last) {
        }

        return $this->last;
    }
}

?>
