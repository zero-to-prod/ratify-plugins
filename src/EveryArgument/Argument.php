<?php

namespace Zerotoprod\RatifyPlugins\EveryArgument;

use JsonSerializable;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

/**
 * What an argument must be. It reaches the rule through the settings of PHPStan, so it holds only what can be serialized. Its
 * jsonSerialize() is what a definition shows of it.
 */
interface Argument extends JsonSerializable
{
    public function accepts(Expr $Expr, Scope $Scope, Places $Places): bool;

    /** @return list<array{Node, Node}> each node to replace and what replaces it, when there is one answer */
    public function replacements(Expr $Expr): array;
}
