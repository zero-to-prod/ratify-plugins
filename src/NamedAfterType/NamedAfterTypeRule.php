<?php

namespace Zerotoprod\RatifyPlugins\NamedAfterType;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt;
use PhpParser\Node\UnionType;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;

/**
 * A parameter or property whose type is a class is named after that class, in its exact casing: `AssetsConfig $AssetsConfig`.
 *
 * A promoted parameter is checked as a parameter. A method that overrides one of a parent or interface is left alone, as its
 * parameter names are part of that contract. Variadic parameters, scalars, unions of several classes, and `self`, `static` and
 * `parent` are left alone. A nullable class, or a class with `null`, is checked as the class.
 *
 * @implements NodeCheck<Node>
 */
final readonly class NamedAfterTypeRule implements NodeCheck
{
    /**
     * @internal
     *
     * @param  list<string>  $targets  `parameter` and `property`
     */
    public function __construct(private array $targets) {}

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        if ($Node instanceof FunctionLike) {
            if (! in_array('parameter', $this->targets, true) || ($Node instanceof Stmt\ClassMethod && $this->overrides($Node, $Scope))) {
                return [];
            }

            return array_values(array_filter(array_map(
                fn (Node\Param $Param): ?Finding => $this->parameter($Param),
                $Node->getParams(),
            )));
        }

        if ($Node instanceof Stmt\Property && in_array('property', $this->targets, true)) {
            $class = $this->classOf($Node->type);

            return $class === null ? [] : array_values(array_filter(array_map(
                fn (Node\PropertyItem $PropertyItem): ?Finding => $this->mismatch($PropertyItem->name->toString(), $class, $Node->getStartLine()),
                $Node->props,
            )));
        }

        return [];
    }

    private function parameter(Node\Param $Param): ?Finding
    {
        if ($Param->variadic || ! $Param->var instanceof Variable || ! is_string($Param->var->name)) {
            return null;
        }

        $class = $this->classOf($Param->type);

        return $class === null ? null : $this->mismatch($Param->var->name, $class, $Param->getStartLine());
    }

    private function mismatch(string $name, string $class, int $line): ?Finding
    {
        return $name === $class ? null : new Finding($line, "\$$name has the type $class, so it should be named \$$class.");
    }

    /** The name of the class that a type is, as it is written, or null when it is not one class. */
    private function classOf(?Node $type): ?string
    {
        if ($type instanceof NullableType) {
            return $this->classOf($type->type);
        }

        if ($type instanceof UnionType) {
            $classes = array_values(array_filter($type->types, fn (Node $member): bool => ! ($member instanceof Identifier && strtolower($member->toString()) === 'null')));

            return count($classes) === 1 ? $this->classOf($classes[0]) : null;
        }

        if (! $type instanceof Name || in_array(strtolower($type->toString()), ['self', 'static', 'parent'], true)) {
            return null;
        }

        return $type->getLast();
    }

    private function overrides(Stmt\ClassMethod $ClassMethod, Scope $Scope): bool
    {
        $ClassReflection = $Scope->getClassReflection();

        if ($ClassReflection === null) {
            // @codeCoverageIgnoreStart
            return false;
            // @codeCoverageIgnoreEnd
        }

        $method = $ClassMethod->name->toString();

        foreach ($ClassReflection->getAncestors() as $ancestor) {
            if ($ancestor->getName() !== $ClassReflection->getName() && $ancestor->hasNativeMethod($method)) {
                return true;
            }
        }

        return false;
    }
}
