<?php

namespace Acme\Fixture\Attributes;

use Attribute;

/** Marks an enum whose cases are the columns of a table. */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Table
{
    public function __construct(public string $name) {}
}
