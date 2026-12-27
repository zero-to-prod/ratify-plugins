<?php

namespace Zerotoprod\RatifyPlugins\Pint;

use Zerotoprod\Ratify\Contribution;
use Zerotoprod\RatifyPlugins\Leaf;

/** A rule of Pint, by the name it has there, where it differs from the preset. */
final readonly class PintRule implements Contribution
{
    use Leaf;

    /** @param  bool|array<string, mixed>  $value  whether it is on, or its options */
    public function __construct(public string $name, public bool|array $value = true) {}

    public function key(): string
    {
        return $this->name;
    }
}
