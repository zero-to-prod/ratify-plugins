<?php

namespace Acme\Fixture\Actions;

// then: new TwiceAction()()
class TwiceAction
{
    public function __construct(private string $name = ' a ')
    {
        $this->name = trim($name);
    }

    public function __invoke(): string
    {
        return $this->name;
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new TwiceAction()()
final class TwiceAction
{
    public function __construct(private string $name = ' a ')
    {
        $this->name = trim($name);
    }

    public function __invoke(): string
    {
        return $this->name;
    }
}

?>
