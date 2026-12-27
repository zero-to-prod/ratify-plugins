<?php

namespace Acme\Fixture\Http\Attributes;

use Attribute;

/** Marks the controller parameter that who is signed in is injected into. */
#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class SignedInUser {}
