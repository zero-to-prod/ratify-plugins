<?php

namespace Zerotoprod\RatifyPlugins\Rector;

use Zerotoprod\Ratify\Contribution;

/** A set of rules that a package has for Rector. */
final readonly class RectorSet implements Contribution
{
    public function __construct(public string $file) {}

    public function key(): string
    {
        return $this->file;
    }
}
