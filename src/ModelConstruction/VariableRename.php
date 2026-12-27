<?php

namespace Zerotoprod\RatifyPlugins\ModelConstruction;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/**
 * Renames a variable throughout the function assigning it, and only where that cannot change what runs.
 *
 * A rename onto a name in use merges two variables, and the result still parses, so anything
 * in doubt is left to be renamed by hand.
 *
 * @internal
 */
final readonly class VariableRename
{
    /**
     * @param  array<Node>  $nodes  what holds the assignments
     * @param  list<array{Expr\Assign, string}>  $wanted  each assignment and the name its variable should have
     * @return array<int, list<array{Node, Node}>> the replacements, by the line of the assigned expression
     */
    public static function fixes(array $nodes, array $wanted): array
    {
        $claims = [];

        foreach ($wanted as [$Assign, $name]) {
            $Function = self::functionHolding($nodes, $Assign);

            if ($Function !== null) {
                $claims[spl_object_id($Function)." $name"][] = [$Function, $Assign, $name];
            }
        }

        $fixes = [];

        foreach ($claims as $claim) {
            // Two variables wanting one name would become one.
            if (count($claim) !== 1) {
                continue;
            }

            [[$Function, $Assign, $name]] = $claim;

            if (! $Assign->var instanceof Expr\Variable || ! is_string($Assign->var->name) || ! self::isSafe($Function, $Assign->var->name, $name)) {
                continue;
            }

            foreach (self::named($Function, $Assign->var->name) as $Variable) {
                $fixes[$Assign->expr->getStartLine()][] = [$Variable, new Expr\Variable($name)];
            }
        }

        return $fixes;
    }

    /**
     * The closest function, method or closure around the node. None for one in an arrow function or outside them all.
     *
     * @param  array<Node>  $nodes
     */
    private static function functionHolding(array $nodes, Node $Node): ?Node\FunctionLike
    {
        $holding = array_filter(
            (new NodeFinder)->findInstanceOf($nodes, Node\FunctionLike::class),
            fn (Node\FunctionLike $Function): bool => $Function->getStartFilePos() <= $Node->getStartFilePos()
                && $Function->getEndFilePos() >= $Node->getEndFilePos(),
        );

        usort($holding, fn (Node $a, Node $b): int => $b->getStartFilePos() <=> $a->getStartFilePos());

        $Closest = $holding[0] ?? null;

        return $Closest instanceof Expr\ArrowFunction ? null : $Closest;
    }

    /** @return array<Expr\Variable> */
    private static function named(Node $Node, string $name): array
    {
        return array_filter(
            (new NodeFinder)->findInstanceOf([$Node], Expr\Variable::class),
            fn (Expr\Variable $Variable): bool => $Variable->name === $name,
        );
    }

    private static function isSafe(Node\FunctionLike $FunctionLike, string $from, string $to): bool
    {
        // A closure that captures either name shares it with the code around it.
        if ($FunctionLike instanceof Expr\Closure && array_any($FunctionLike->uses, fn (Node\ClosureUse $Use): bool => $Use->var->name === $from || $Use->var->name === $to)) {
            return false;
        }

        $writes = 0;

        foreach ((new NodeFinder)->find([$FunctionLike], fn (): bool => true) as $Node) {
            // `$$name`, and whatever reads variables by name.
            if (($Node instanceof Expr\Variable && (! is_string($Node->name) || $Node->name === $to))
                || $Node instanceof Expr\Include_ || $Node instanceof Expr\Eval_
                || ($Node instanceof Expr\FuncCall && in_array(strtolower((string) Syntax::called($Node)), ['compact', 'extract', 'get_defined_vars'], true))) {
                return false;
            }

            // A parameter is part of a signature, or hides the variable.
            if (($Node instanceof Node\Param || $Node instanceof Stmt\Global_ || $Node instanceof Stmt\Static_) && self::named($Node, $from) !== []) {
                return false;
            }

            // A closure naming it without capturing it has its own variable.
            if ($Node instanceof Expr\Closure && $Node !== $FunctionLike && self::named($Node, $from) !== []
                && ! array_any($Node->uses, fn (Node\ClosureUse $Use): bool => $Use->var->name === $from)) {
                return false;
            }

            if (str_contains((string) $Node->getDocComment()?->getText(), "\$$from")) {
                return false;
            }

            $writes += count(array_filter(self::written($Node), fn (Node $Target): bool => self::named($Target, $from) !== []));
        }

        // Written again, it would hold something the new name does not describe.
        return $writes === 1;
    }

    /** @return array<Node> what the node assigns to */
    private static function written(Node $Node): array
    {
        if ($Node instanceof Expr\Assign || $Node instanceof Expr\AssignRef || $Node instanceof Expr\AssignOp
            || $Node instanceof Expr\PreInc || $Node instanceof Expr\PostInc || $Node instanceof Expr\PreDec || $Node instanceof Expr\PostDec) {
            return [$Node->var];
        }

        if ($Node instanceof Stmt\Foreach_) {
            return array_filter([$Node->keyVar, $Node->valueVar]);
        }

        return $Node instanceof Stmt\Catch_ && $Node->var !== null ? [$Node->var] : [];
    }
}
