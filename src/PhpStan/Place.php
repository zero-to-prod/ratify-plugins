<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;

/**
 * Where code is, as all the names that `in` and `except` may give for it.
 *
 * Code of a trait is where it is written, and where the class is that uses it. A class without a name, and code outside a class, is at its namespace.
 */
final readonly class Place
{
    /** @return list<string> */
    public static function of(Scope $Scope): array
    {
        $nameOf = fn (?ClassReflection $ClassReflection): string => $ClassReflection === null || $ClassReflection->isAnonymous() ? (string) $Scope->getNamespace() : $ClassReflection->getName();
        $Trait = $Scope->getTraitReflection();

        return [$nameOf($Trait ?? $Scope->getClassReflection()), $nameOf($Scope->getClassReflection()), $Trait?->getFileName() ?? $Scope->getFile()];
    }

    /**
     * What is written in a namespace is at each class of it too. Naming one in `except` leaves out all that is beside it, such as its imports.
     *
     * @param  array<Node>  $nodes  what the namespace holds
     * @return list<string>
     */
    public static function among(array $nodes, string $namespace, string $file): array
    {
        return [$namespace, $file, ...array_values(array_map(
            fn (ClassLike $ClassLike): string => $ClassLike->name === null ? '' : (string) $ClassLike->namespacedName,
            new NodeFinder()->findInstanceOf($nodes, ClassLike::class),
        ))];
    }
}
