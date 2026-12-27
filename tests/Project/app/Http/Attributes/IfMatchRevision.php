<?php

namespace Acme\Fixture\Http\Attributes;

use Attribute;

/** Marks the controller parameter that the revision of If-Match is injected into. */
#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class IfMatchRevision {}
