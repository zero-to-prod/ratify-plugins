<?php

namespace Acme\Shop\Support;

use Attribute;

/** Which field of a source a property is read from. */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Field
{
    public function __construct(public \BackedEnum $key) {}
}
