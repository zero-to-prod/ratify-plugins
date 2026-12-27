<?php

namespace Acme\Fixture\Http\Attributes;

use Attribute;

/** Marks the props that a page declares its shape with. */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Page {}
