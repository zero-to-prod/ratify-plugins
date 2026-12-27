<?php

namespace Acme\Fixture\Http\Attributes;

use Attribute;

/** Marks the controller parameter that a request model is injected into. */
#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class FromRequest {}
