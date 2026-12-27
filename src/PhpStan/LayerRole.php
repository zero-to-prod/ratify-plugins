<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use BackedEnum;
use Zerotoprod\Ratify\Contribution;
use Zerotoprod\RatifyPlugins\Leaf;

/** A layer that is several folders, by the name that the rules have for it. */
final readonly class LayerRole implements Contribution
{
    use Leaf;

    /** @param  list<BackedEnum>  $layers */
    public function __construct(public string $name, public array $layers) {}

    public function key(): string
    {
        return $this->name;
    }
}
