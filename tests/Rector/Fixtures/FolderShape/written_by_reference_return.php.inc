<?php

namespace Acme\Fixture\Actions;

class ReturnsReferenceAction
{
    private array $items;

    public function &__invoke(): array
    {
        return $this->items;
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

final class ReturnsReferenceAction
{
    private array $items;

    public function &__invoke(): array
    {
        return $this->items;
    }
}

?>
