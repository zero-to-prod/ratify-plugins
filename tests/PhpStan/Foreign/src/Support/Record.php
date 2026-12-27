<?php

namespace Acme\Shop\Support;

/** What this project calls a DataModel. */
abstract class Record
{
    /** @param  array<string, mixed>  $values */
    public static function from(array $values): static
    {
        return new static;
    }

    final public function __construct() {}
}
