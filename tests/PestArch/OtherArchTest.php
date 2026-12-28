<?php

namespace Tests\PestArch;

use Zerotoprod\Ratify\Ratify;
use Zerotoprod\RatifyPlugins\PestArch\ArchTest;

/** An arch test of a project's own, which only has a name. */
final readonly class OtherArchTest implements ArchTest
{
    public function __construct(private string $name) {}

    public function key(): string
    {
        return $this->name;
    }

    public function register(Ratify $Ratify): void {}
}
