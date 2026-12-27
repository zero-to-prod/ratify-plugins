<?php

namespace Acme\Fixture\Actions;

// then: new OnceAction()()
class OnceAction
{
    private array $items;

    private int $count;

    public function __construct(private string $name = 'a')
    {
        [$this->items, $this->count] = [[2, 1], 2];
    }

    public function __invoke(): array
    {
        $items = $this->items;
        sort($items);

        return [count($this->items), $this->count, $this->name, ...$items];
    }
}

?>
-----
<?php

namespace Acme\Fixture\Actions;

// then: new OnceAction()()
final readonly class OnceAction
{
    private array $items;

    private int $count;

    public function __construct(private string $name = 'a')
    {
        [$this->items, $this->count] = [[2, 1], 2];
    }

    public function __invoke(): array
    {
        $items = $this->items;
        sort($items);

        return [count($this->items), $this->count, $this->name, ...$items];
    }
}

?>
