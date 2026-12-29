<?php

namespace Zerotoprod\RatifyPlugins\Rector;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Rector\Rector\AbstractRector;

/**
 * A private or protected promoted constructor parameter is named after its class type, in the class's own casing.
 * The property it promotes, each read of it through `$this`, its `@param` tag, and each use in the constructor follow.
 *
 * A public promoted property is left alone, since other code reads it by its name. A parameter is left alone when
 * its name is taken, and a parameter that is no class is left alone as well.
 */
final class RenamePromotedParamRector extends AbstractRector
{
    /** @return array<class-string<Node>> */
    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    /** @param  Class_  $node */
    public function refactor(Node $node): ?Node
    {
        $hasChanged = false;

        foreach ($node->getMethods() as $ClassMethod) {
            if (! $this->isName($ClassMethod, '__construct')) {
                continue;
            }

            foreach ($ClassMethod->params as $Param) {
                $expected = $this->expectedName($Param);

                if ($expected === null) {
                    continue;
                }

                $current = $this->getName($Param->var);

                if ($current === null || $current === $expected || $this->isTaken($ClassMethod, $expected)) {
                    continue;
                }

                $Param->var = new Variable($expected);
                $this->renameDocblockParam($ClassMethod, $current, $expected);
                $this->renameVariables($ClassMethod, $current, $expected);
                $this->renamePropertyReads($node, $current, $expected);
                $hasChanged = true;
            }
        }

        return $hasChanged ? $node : null;
    }

    /** The class name a private or protected promoted parameter is typed with, or null when it is none of these. */
    private function expectedName(Param $Param): ?string
    {
        $isPromoted = $Param->flags !== 0 && ($Param->flags & Class_::MODIFIER_PUBLIC) === 0;
        $Type = $Param->type instanceof NullableType ? $Param->type->type : $Param->type;

        if (! $isPromoted || $Param->variadic || ! $Type instanceof Name) {
            return null;
        }

        return $Type->getLast();
    }

    private function isTaken(ClassMethod $ClassMethod, string $name): bool
    {
        foreach ($ClassMethod->params as $Param) {
            if ($this->getName($Param->var) === $name) {
                return true;
            }
        }

        return false;
    }

    /** Renames the `@param` tag of the constructor's docblock, so that it still names a parameter. */
    private function renameDocblockParam(ClassMethod $ClassMethod, string $current, string $expected): void
    {
        $Doc = $ClassMethod->getDocComment();

        if ($Doc === null) {
            return;
        }

        $text = preg_replace(
            '/(@param\s+[^\$\n]*\$)'.preg_quote($current, '/').'\b/',
            '${1}'.$expected,
            $Doc->getText(),
        );

        $ClassMethod->setDocComment(new Doc($text ?? $Doc->getText()));
    }

    /** Renames the parameter's variable in the constructor body, where it is in scope. */
    private function renameVariables(ClassMethod $ClassMethod, string $current, string $expected): void
    {
        $this->traverseNodesWithCallable($ClassMethod->stmts ?? [], function (Node $Node) use ($current, $expected): ?Node {
            if ($Node instanceof Variable && $Node->name === $current) {
                $Node->name = $expected;

                return $Node;
            }

            return null;
        });
    }

    /** Renames the property, which every method of the class reads through `$this`. */
    private function renamePropertyReads(Class_ $Class_, string $current, string $expected): void
    {
        $this->traverseNodesWithCallable($Class_->stmts, function (Node $Node) use ($current, $expected): ?Node {
            if ($Node instanceof PropertyFetch && $this->isName($Node->var, 'this') && $this->isName($Node->name, $current)) {
                $Node->name = new Identifier($expected);

                return $Node;
            }

            return null;
        });
    }
}
