<?php

namespace Tests\PhpStan;

use Zerotoprod\Ratify\Architecture;

/** Runs a rule as tests/Project sets it up, over a fixture that is written for that project. */
class FixtureRuleTestCase extends BoundaryRuleTestCase
{
    /** The folder of that project. */
    public static function root(): string
    {
        return dirname(__DIR__).'/Project';
    }

    protected static function architecture(): Architecture
    {
        return Architecture::load(self::root().'/architecture.php');
    }
}
