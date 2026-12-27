<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use BackedEnum;
use Zerotoprod\Ratify\Contribution;

/** A layer that is several folders, by the name that the rules have for it. */
final readonly class LayerRole implements Contribution
{
    /** @param  list<BackedEnum>  $layers */
    public function __construct(public string $name, public array $layers) {}

    public function key(): string
    {
        return $this->name;
    }
}
