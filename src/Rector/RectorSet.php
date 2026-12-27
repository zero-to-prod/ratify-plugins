<?php

namespace Zerotoprod\RatifyPlugins\Rector;

use Zerotoprod\Ratify\Contribution;
use Zerotoprod\RatifyPlugins\Leaf;

/** A set of rules that a package has for Rector. */
final readonly class RectorSet implements Contribution
{
    use Leaf;

    public function __construct(public string $file) {}

    public function key(): string
    {
        return $this->file;
    }
}
