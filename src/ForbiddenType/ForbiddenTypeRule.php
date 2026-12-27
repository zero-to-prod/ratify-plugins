<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenType;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * A parameter, property or result is not declared with one of these types, always or when it has one of these names.
 *
 * Only native types are read, so one that a docblock alone names passes.
 *
 * @implements NodeCheck<Node>
 */
final readonly class ForbiddenTypeRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  list<string>  $types
     * @param  list<string>  $targets  `parameter`, `property` and `return`
     * @param  string|null  $names  a regular expression
     * @param  array<string, list<string>>  $allowed  names that a class may have after all
     *
     * @throws InvalidArgumentException when `names` is not a regular expression
     */
    public function __construct(
        private Boundaries $Boundaries,
        private array $types,
        private string $message,
        private array $targets,
        private ?string $names = null,
        private array $allowed = [],
    ) {
        $names === null || Syntax::assertPattern($names, '`names`');
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        [$targets, $names, $declared] = $this->declared($Node);
        $type = array_intersect($targets, $this->targets) === [] ? null : $this->typeIn($declared, $this->types, $Scope);

        if ($type === null) {
            return [];
        }

        $allowed = $this->allowed[$Scope->getClassReflection()?->getName() ?? ''] ?? [];

        return array_map(
            fn (string $name): Finding => new Finding($Node->getStartLine(), "$name is declared as $type. $this->message"),
            array_filter($names, fn (string $name): bool => ! in_array($name, $allowed, true) && ($this->names === null || preg_match($this->names, $name) === 1)),
        );
    }

    /** @return array{list<string>, list<string>, ?Node} which targets a node is, its names and its type */
    private function declared(Node $Node): array
    {
        if ($Node instanceof Node\Param) {
            return [$Node->isPromoted() ? ['parameter', 'property'] : ['parameter'], $Node->var instanceof Variable && is_string($Node->var->name) ? [$Node->var->name] : [], $Node->type];
        }

        if ($Node instanceof Stmt\Property) {
            return [['property'], array_map(fn (Node\PropertyItem $PropertyItem): string => $PropertyItem->name->toString(), array_values($Node->props)), $Node->type];
        }

        return $Node instanceof FunctionLike
            ? [['return'], [$Node instanceof Stmt\ClassMethod || $Node instanceof Stmt\Function_ ? $Node->name->toString() : 'A closure'], $Node->getReturnType()]
            : [[], [], null];
    }

    /**
     * The first of the types that the declared one names, alone, nullable or with others.
     *
     * @param  list<string>  $types
     */
    private function typeIn(?Node $declared, array $types, Scope $Scope): ?string
    {
        if ($declared instanceof Node\NullableType) {
            return $this->typeIn($declared->type, $types, $Scope);
        }

        if ($declared instanceof Node\UnionType || $declared instanceof Node\IntersectionType) {
            return array_find(array_map(fn (Node $type): ?string => $this->typeIn($type, $types, $Scope), $declared->types), fn (?string $type): bool => $type !== null);
        }

        $name = $declared instanceof Name ? $Scope->resolveName($declared) : ($declared instanceof Identifier ? $declared->toLowerString() : '');

        return in_array($name, $types, true) || ($declared instanceof Name && $this->Boundaries->isAny($name, $types)) ? $name : null;
    }
}
