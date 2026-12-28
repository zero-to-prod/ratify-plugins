<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use InvalidArgumentException;
use PHPStan\Reflection\ReflectionProvider;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * An argument that names classes, which are looked for when the rule is made. A definition is read where they may not load, and an
 * argument would otherwise match nothing without a word.
 */
interface Checked extends Argument
{
    /** @throws InvalidArgumentException when what it names cannot be used */
    public function check(ReflectionProvider $ReflectionProvider, Places $Places): void;
}
