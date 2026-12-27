<?php

namespace Zerotoprod\RatifyPlugins\Rector;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Reflection\ParametersAcceptor;

/**
 * Whether a class writes its own properties in a way that `readonly` would forbid. The rule needs a
 * `$ReflectionResolver`. A write that it cannot see, as from another class, is not found.
 *
 * @internal
 */
trait FindsPropertyWrites
{
    /** A write that may happen more than once, where a readonly property takes only one. */
    private const int often = 2;

    private function writesProperties(ClassLike $ClassLike, string $class): bool
    {
        foreach ($ClassLike->getMethods() as $ClassMethod) {
            $writes = $this->writesIn($ClassMethod, $class);

            if ($ClassMethod->name->toLowerString() !== '__construct') {
                if ($writes !== []) {
                    return true;
                }

                continue;
            }

            foreach ($ClassMethod->params as $Param) {
                if ($Param->isPromoted() && $Param->var instanceof Expr\Variable && is_string($Param->var->name)) {
                    $writes[$Param->var->name] = ($writes[$Param->var->name] ?? 0) + 1;
                }
            }

            // Both branches of an `if` count, so a class that writes in each is left alone, though PHP would allow it.
            if ($writes !== [] && max($writes) > 1) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, int> how often each property is written, by name */
    private function writesIn(ClassMethod $ClassMethod, string $class): array
    {
        $writes = [];
        $count = function (?Expr $Expr, bool $isPlain) use (&$writes, $class): void {
            foreach ($this->propertiesIn($Expr, $class) as [$PropertyFetch, $isWhole]) {
                $isThis = $PropertyFetch->var instanceof Expr\Variable && $PropertyFetch->var->name === 'this';
                $name = $PropertyFetch->name instanceof Node\Identifier ? $PropertyFetch->name->toString() : '*';
                $isOnce = $isPlain && $isWhole && $isThis && $name !== '*';
                $writes[$name] = ($writes[$name] ?? 0) + ($isOnce ? 1 : self::often);
            }
        };

        $visit = function (Node $Node, bool $isRepeated) use (&$visit, $count, $ClassMethod): void {
            if ($Node instanceof ClassLike) {
                return;
            }

            foreach ($this->written($Node) as $Expr) {
                $count($Expr, ! $isRepeated && $Node instanceof Expr\Assign && $Expr === $Node->var);
            }

            if ($ClassMethod->byRef && $Node instanceof Stmt\Return_) {
                $count($Node->expr, false);
            }

            $isRepeated = $isRepeated || $Node instanceof Stmt\Foreach_ || $Node instanceof Stmt\For_ || $Node instanceof Stmt\While_
                || $Node instanceof Stmt\Do_ || ($Node instanceof FunctionLike && $Node !== $ClassMethod);

            foreach ($Node->getSubNodeNames() as $name) {
                foreach (is_array($Node->{$name}) ? $Node->{$name} : [$Node->{$name}] as $Child) {
                    if ($Child instanceof Node) {
                        $visit($Child, $isRepeated);
                    }
                }
            }
        };

        $visit($ClassMethod, false);

        return $writes;
    }

    /** @return list<Expr> what the node writes to, or takes a reference to */
    private function written(Node $Node): array
    {
        if ($Node instanceof Expr\Assign) {
            return $this->hasReference($Node->var) ? [$Node->var, $Node->expr] : [$Node->var];
        }

        if ($Node instanceof Expr\AssignRef) {
            return [$Node->var, $Node->expr];
        }

        if ($Node instanceof Expr\AssignOp || $Node instanceof Expr\PreInc || $Node instanceof Expr\PreDec
            || $Node instanceof Expr\PostInc || $Node instanceof Expr\PostDec) {
            return [$Node->var];
        }

        if ($Node instanceof Stmt\Unset_) {
            return array_values($Node->vars);
        }

        if ($Node instanceof Stmt\Foreach_) {
            $isReferenced = $Node->byRef || $this->hasReference($Node->valueVar);

            return array_values(array_filter([$Node->valueVar, $Node->keyVar, $isReferenced ? $Node->expr : null]));
        }

        if ($Node instanceof ArrayItem) {
            return $Node->byRef ? [$Node->value] : [];
        }

        if ($Node instanceof Expr\FuncCall || $Node instanceof Expr\MethodCall || $Node instanceof Expr\StaticCall || $Node instanceof Expr\New_) {
            return $this->passedByReference($Node);
        }

        return [];
    }

    /** Whether a destructured array takes a reference, which reaches into what is on the right. */
    private function hasReference(Expr $Expr): bool
    {
        return ($Expr instanceof Expr\List_ || $Expr instanceof Expr\Array_)
            && array_any($Expr->items, fn (?ArrayItem $ArrayItem): bool => $ArrayItem !== null && ($ArrayItem->byRef || $this->hasReference($ArrayItem->value)));
    }

    /** @return list<Expr> */
    private function passedByReference(Expr\FuncCall|Expr\MethodCall|Expr\StaticCall|Expr\New_ $Call): array
    {
        if ($Call->isFirstClassCallable() || ! array_any($Call->getArgs(), fn (Arg $Arg): bool => $this->rootOf($Arg->value) instanceof PropertyFetch)) {
            return [];
        }

        $Variant = $this->ReflectionResolver->resolveFunctionLikeReflectionFromCall($Call)?->getVariants()[0] ?? null;

        if (! $Variant instanceof ParametersAcceptor) {
            return [];
        }

        $passed = [];

        foreach ($Call->getArgs() as $position => $Arg) {
            foreach ($Variant->getParameters() as $index => $Parameter) {
                $isIts = $Arg->name !== null ? $Arg->name->toString() === $Parameter->getName() : $index === $position || ($Parameter->isVariadic() && $index < $position);

                if ($isIts && $Parameter->passedByReference()->yes()) {
                    $passed[] = $Arg->value;
                }
            }
        }

        return $passed;
    }

    private function rootOf(?Expr $Expr): ?Expr
    {
        while ($Expr instanceof ArrayDimFetch) {
            $Expr = $Expr->var;
        }

        return $Expr;
    }

    /** @return list<array{PropertyFetch, bool}> the properties of the class that a written expression names, and whether as a whole */
    private function propertiesIn(?Expr $Expr, string $class): array
    {
        if ($Expr instanceof Expr\List_ || $Expr instanceof Expr\Array_) {
            return array_merge([], ...array_map(fn (?ArrayItem $ArrayItem): array => $this->propertiesIn($ArrayItem?->value, $class), $Expr->items));
        }

        $Root = $this->rootOf($Expr);

        if (! $Root instanceof PropertyFetch || ! $this->isOfClass($Root->var, $class)) {
            return [];
        }

        // `$this->map[$key] = ...` on an ArrayAccess object changes the object, not the property.
        return $Root !== $Expr && $this->getType($Root)->isObject()->yes() ? [] : [[$Root, $Root === $Expr]];
    }

    /** `$this`, or another object of the class, as in a method that changes a clone. */
    private function isOfClass(Expr $Expr, string $class): bool
    {
        return $Expr instanceof Expr\Variable && $Expr->name === 'this'
            || in_array($class, $this->getType($Expr)->getObjectClassNames(), true);
    }
}
