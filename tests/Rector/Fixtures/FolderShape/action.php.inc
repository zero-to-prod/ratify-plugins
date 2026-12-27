<?php

namespace Acme\Fixture\Actions;

class MutableFreeAction
{
    public function __construct(private \stdClass $client) {}

    public function __invoke(): void
    {
        $this->client->count = 1;
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

final readonly class MutableFreeAction
{
    public function __construct(private \stdClass $client) {}

    public function __invoke(): void
    {
        $this->client->count = 1;
    }
}

?>
