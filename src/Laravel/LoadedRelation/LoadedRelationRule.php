<?php

namespace Zerotoprod\RatifyPlugins\Laravel\LoadedRelation;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Type\TypeCombinator;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Reflection;

/**
 * Reading a property of a model that holds a model, or a collection of them, is reading a relation, which queries the database.
 *
 * @implements NodeCheck<PropertyFetch>
 */
final readonly class LoadedRelationRule implements NodeCheck
{
    /** @internal */
    public function __construct(private Reflection $Reflection) {}

    public function getNodeType(): string
    {
        return PropertyFetch::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        if (! $Node->name instanceof Identifier) {
            return [];
        }

        $loads = array_any(
            TypeCombinator::removeNull($Scope->getType($Node))->getObjectClassNames(),
            fn (string $class): bool => $this->Reflection->isA($class, Model::class) || $this->Reflection->isA($class, Collection::class),
        );
        $class = array_find(TypeCombinator::removeNull($Scope->getType($Node->var))->getObjectClassNames(), fn (string $class): bool => $this->Reflection->isA($class, Model::class));

        return ! $loads || $class === null ? [] : [new Finding(
            $Node->getStartLine(),
            "$class::\${$Node->name->toString()} reads a relation, which queries the database unless it was loaded before. That is not seen here.",
        )];
    }
}
