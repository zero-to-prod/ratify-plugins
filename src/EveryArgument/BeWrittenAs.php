<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/** An expression of one of these forms, such as an array or a closure. */
final readonly class BeWrittenAs implements Argument
{
    /**
     * @param  list<string>  $nodes  classes of nodes, such as Array_
     *
     * @throws InvalidArgumentException when there is none, or one is not a node
     */
    public function __construct(private array $nodes)
    {
        $nodes !== [] || throw new InvalidArgumentException('BeWrittenAs has no node, so nothing would pass.');

        foreach ($nodes as $node) {
            is_a($node, Node::class, true) || throw new InvalidArgumentException("BeWrittenAs names $node, which is not a node.");
        }
    }

    public function accepts(Expr $Expr, Scope $Scope, Places $Places): bool
    {
        return array_any($this->nodes, fn (string $node): bool => $Expr instanceof $node);
    }

    public function replacements(Expr $Expr): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['beWrittenAs' => $this->nodes];
    }
}
