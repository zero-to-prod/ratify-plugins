<?php

namespace Acme\Shop\Support;

use Attribute;

/** Marks what the frontend has a type for. */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Typed {}
