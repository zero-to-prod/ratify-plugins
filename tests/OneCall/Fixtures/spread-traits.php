<?php

namespace Fixtures\Spread;

trait Far
{
    // Written so that the call begins as far into this file as the constructor of the class that uses it does into its own. This is there to make it so.
    public function now(): int
    {
        return time();
    }
}

trait Looped
{
    public function each(): void
    {
        foreach ([1, 2] as $one) {
            time();
        }
    }
}
