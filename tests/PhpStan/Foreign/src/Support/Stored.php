<?php

namespace Acme\Shop\Support;

use Attribute;

/** The table whose columns an enum lists. */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Stored
{
    public function __construct(public string $table) {}
}
