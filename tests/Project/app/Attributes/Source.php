<?php

namespace Acme\Fixture\Attributes;

use Attribute;
use BackedEnum;

/** Names the key that a property of a DataModel is read from. */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Source
{
    public function __construct(public BackedEnum $source) {}
}
