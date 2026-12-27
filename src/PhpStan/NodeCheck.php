<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;

/**
 * Finds what breaks a rule in one node. PlacedRule asks it only where the rule applies, and reports what it finds.
 *
 * @template T of Node
 */
interface NodeCheck
{
    /** @return class-string<T> */
    public function getNodeType(): string;

    /**
     * @param  T  $Node
     * @return array<Finding>
     */
    public function findings(Node $Node, Scope $Scope): array;
}
