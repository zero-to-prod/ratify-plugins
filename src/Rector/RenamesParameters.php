<?php

namespace Zerotoprod\RatifyPlugins\Rector;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;

/** What a rule that names a parameter after its class needs to rename it, and what it says of it, in its body. */
trait RenamesParameters
{
    /** Renames the `@param` tag of the docblock, so that it still names a parameter. */
    private function renameDocblockParam(Node $Node, string $current, string $expected): void
    {
        $Doc = $Node->getDocComment();

        if ($Doc === null) {
            return;
        }

        $text = preg_replace(
            '/(@param\s+[^\$\n]*\$)'.preg_quote($current, '/').'\b/',
            '${1}'.$expected,
            $Doc->getText(),
        );

        $Node->setDocComment(new Doc($text ?? $Doc->getText()));
    }

    /**
     * Renames the parameter's variable in the body, where it is in scope.
     *
     * @param  array<Node>  $body
     */
    private function renameVariables(array $body, string $current, string $expected): void
    {
        $this->traverseNodesWithCallable($body, function (Node $Node) use ($current, $expected): ?Node {
            if ($Node instanceof Variable && $Node->name === $current) {
                $Node->name = $expected;

                return $Node;
            }

            return null;
        });
    }
}
