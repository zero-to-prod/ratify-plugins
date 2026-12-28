<?php

namespace Zerotoprod\RatifyPlugins\ForbiddenSyntax;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\ClassMatcher;
use Zerotoprod\RatifyPlugins\PhpStan\FileCheck;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\Syntax;

/** Syntax nodes that the project does without. It reads what is written, and no types. */
final readonly class ForbiddenSyntaxRule implements FileCheck
{
    /**
     * @internal
     *
     * @param  list<string>  $nodes
     * @param  ClassMatcher|null  $declaring  the classes it is about, by the namespaces that declare one
     *
     * @throws InvalidArgumentException when `nodes` names no node
     */
    public function __construct(
        private string $instead,
        private array $nodes,
        private ?ClassMatcher $declaring = null,
    ) {
        foreach ($nodes as $node) {
            is_a($node, Node::class, true) || throw new InvalidArgumentException("`nodes` names $node, which is not a node.");
        }
    }

    public function findings(array $nodes, string $namespace, Scope $Scope): array
    {
        if (! $this->selects($nodes)) {
            return [];
        }

        return array_map(
            fn (Node $Node): Finding => new Finding($Node->getStartLine(), $this->instead),
            new NodeFinder()->find($nodes, $this->isForbidden(...)),
        );
    }

    private function isForbidden(Node $Node): bool
    {
        return array_any($this->nodes, fn (string $node): bool => $Node instanceof $node);
    }

    /**
     * Whether the namespace declares a class that `declaring` selects. Every namespace without it.
     *
     * @param  array<Node>  $nodes
     */
    private function selects(array $nodes): bool
    {
        $declaring = $this->declaring;

        if ($declaring === null) {
            return true;
        }

        return array_any(
            Syntax::find($nodes, ClassLike::class),
            fn (ClassLike $ClassLike): bool => $ClassLike->name !== null && $declaring->matches((string) $ClassLike->namespacedName),
        );
    }
}
