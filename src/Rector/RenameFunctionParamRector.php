<?php

namespace Zerotoprod\RatifyPlugins\Rector;

use PhpParser\Node;
use PhpParser\Node\ClosureUse;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Function_;
use PhpParser\NodeFinder;
use Rector\Rector\AbstractRector;

/**
 * A parameter of a function, a closure or an arrow function that is typed with a class is named after that class, as
 * `Middleware $Middleware`. This reaches procedural files, such as a bootstrap file, where a class has no constructor to
 * promote from.
 *
 * A variadic parameter, and one typed with `self`, `parent` or `static`, is left alone. A parameter is also left alone
 * when its expected name is taken by a parameter or a `use`, and when a function nested in its body mentions its current
 * name, since renaming it there would have to follow every nested scope.
 */
final class RenameFunctionParamRector extends AbstractRector
{
    use RenamesParameters;

    /** @return array<class-string<Node>> */
    public function getNodeTypes(): array
    {
        return [Function_::class, Closure::class, ArrowFunction::class];
    }

    /** @param  Function_|Closure|ArrowFunction  $node */
    public function refactor(Node $node): ?Node
    {
        $body = $node instanceof ArrowFunction ? [$node->expr] : ($node->stmts ?? []);
        $hasChanged = false;

        foreach ($node->params as $Param) {
            $expected = $this->expectedName($Param);

            if ($expected === null) {
                continue;
            }

            $current = $this->getName($Param->var);

            if ($current === null || $current === $expected || $this->isTaken($node, $expected) || $this->mentionedInNested($body, $current)) {
                continue;
            }

            $Param->var = new Variable($expected);
            $this->renameDocblockParam($node, $current, $expected);
            $this->renameVariables($body, $current, $expected);
            $hasChanged = true;
        }

        return $hasChanged ? $node : null;
    }

    /** The class name a parameter is typed with, or null when it is not one class. */
    private function expectedName(Param $Param): ?string
    {
        $Type = $Param->type instanceof NullableType ? $Param->type->type : $Param->type;

        if ($Param->variadic || ! $Type instanceof Name || in_array(strtolower($Type->toString()), ['self', 'parent', 'static'], true)) {
            return null;
        }

        return $Type->getLast();
    }

    /** Whether a parameter or a `use` of the function already has the name. */
    private function isTaken(Function_|Closure|ArrowFunction $Node, string $name): bool
    {
        foreach ($Node->params as $Param) {
            if ($this->getName($Param->var) === $name) {
                return true;
            }
        }

        if ($Node instanceof Closure) {
            foreach ($Node->uses as $ClosureUse) {
                if ($this->getName($ClosureUse->var) === $name) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether a function nested in the body has the variable, as a parameter, a `use` or a read of it.
     *
     * @param  array<Node>  $body
     */
    private function mentionedInNested(array $body, string $name): bool
    {
        $found = false;

        $this->traverseNodesWithCallable($body, function (Node $Node) use ($name, &$found): ?Node {
            if ($Node instanceof Function_ || $Node instanceof Closure || $Node instanceof ArrowFunction) {
                $found = $found || (new NodeFinder)->findFirst($Node, function (Node $Inner) use ($name): bool {
                    if ($Inner instanceof Variable) {
                        return $Inner->name === $name;
                    }

                    if ($Inner instanceof ClosureUse || $Inner instanceof Param) {
                        return $this->getName($Inner->var) === $name;
                    }

                    return false;
                }) !== null;
            }

            return null;
        });

        return $found;
    }
}
