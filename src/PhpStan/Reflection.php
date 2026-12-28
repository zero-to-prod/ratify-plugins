<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use PHPStan\Reflection\ReflectionProvider;

/** What the rules ask of a class by its name. */
final readonly class Reflection
{
    public function __construct(private ReflectionProvider $ReflectionProvider) {}

    public function isA(string $class, string $parent): bool
    {
        return $this->ReflectionProvider->hasClass($class)
            && ($this->ReflectionProvider->getClass($class)->getName() === $parent || $this->ReflectionProvider->getClass($class)->is($parent));
    }

    /** @param  list<string>  $parents */
    public function isAny(string $class, array $parents): bool
    {
        return array_any($parents, fn (string $parent): bool => $this->isA($class, $parent));
    }
}
