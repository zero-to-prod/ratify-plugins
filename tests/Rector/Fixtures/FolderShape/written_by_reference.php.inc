<?php

namespace Acme\Fixture\Actions;

// then: new ReferenceAction()()
class ReferenceAction
{
    public function __construct(private int $count = 0) {}

    public function __invoke(): int
    {
        $count = &$this->count;
        $count++;

        return $this->count;
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new ReferenceAction()()
final class ReferenceAction
{
    public function __construct(private int $count = 0) {}

    public function __invoke(): int
    {
        $count = &$this->count;
        $count++;

        return $this->count;
    }
}

?>
