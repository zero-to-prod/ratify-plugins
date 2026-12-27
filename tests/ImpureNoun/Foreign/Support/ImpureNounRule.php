<?php

namespace Acme\Shop\Support;

/** Pure for being a Record, wherever it is. */
final class ImpureNounRule extends Record
{
    public function violation(): void
    {
        time();
    }
}
