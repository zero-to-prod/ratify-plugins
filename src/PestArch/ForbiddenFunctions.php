<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use Zerotoprod\Ratify\Ratify;

/** Functions that nothing in the project calls. Pest finds a call only of one that exists, and PHPStan reports a call of one that does not. */
final readonly class ForbiddenFunctions implements ArchTest
{
    /**
     * @param  string  $name  what an exemption calls it
     * @param  non-empty-list<string>  $functions
     */
    public function __construct(public string $name, public array $functions) {}

    public function key(): string
    {
        return $this->name;
    }

    public function register(Ratify $Ratify): void
    {
        $functions = $this->functions;
        $ignored = $Ratify->tool(PestArch::class)->ignored($Ratify, $this->name);

        arch("$this->name: nothing calls ".implode(', ', $functions), function () use ($functions, $ignored): void {
            expect($functions)->not->toBeUsed()->ignoring($ignored);
        });
    }
}
