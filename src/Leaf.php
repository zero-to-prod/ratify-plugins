<?php

namespace Zerotoprod\RatifyPlugins;

use Zerotoprod\Ratify\MustAgree;

/** For a contribution that brings nothing else, which most do. */
trait Leaf
{
    use MustAgree;

    public function plugins(): array
    {
        return [];
    }
}
