<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use Zerotoprod\Ratify\Architecture;
use Zerotoprod\RatifyPlugins\Leaf;

/** Functions that nothing in the project calls. Pest finds a call only of one that exists, and PHPStan reports a call of one that does not. */
final readonly class ForbiddenFunctions implements ArchTest
{
    use Leaf;

    /**
     * @param  string  $name  what an exemption calls it
     * @param  non-empty-list<string>  $functions
     */
    public function __construct(public string $name, public array $functions) {}

    public function key(): string
    {
        return $this->name;
    }

    public function register(Architecture $Architecture): void
    {
        $functions = $this->functions;
        $ignored = $Architecture->plugin(PestArch::class)->ignored($Architecture, $this->name);

        arch("$this->name: nothing calls ".implode(', ', $functions), function () use ($functions, $ignored): void {
            expect($functions)->not->toBeUsed()->ignoring($ignored);
        });
    }
}
