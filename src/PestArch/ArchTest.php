<?php

namespace Zerotoprod\RatifyPlugins\PestArch;

use Zerotoprod\Ratify\Architecture;
use Zerotoprod\Ratify\Contribution;

/**
 * A test that PestArch::register() registers. Its key is what an exemption calls it, and its description begins with it. Its other
 * properties are public, as they are printed to show what a change does.
 */
interface ArchTest extends Contribution
{
    /** Its closure must return void, as an expectation that is returned is checked only after the test, which then passes. */
    public function register(Architecture $Architecture): void;
}
