<?php

namespace Acme\Fixture\Actions;

class WrittenPropertyAction
{
    private array $seen;

    public function __invoke(string $key): void
    {
        $this->seen[$key] = true;
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

final class WrittenPropertyAction
{
    private array $seen;

    public function __invoke(string $key): void
    {
        $this->seen[$key] = true;
    }
}

?>
