<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;

/** Finds what breaks a rule in what is written: the imports and code of a file. PlacedRule asks it for each namespace of one where the rule applies. */
interface FileCheck
{
    /**
     * @param  array<Node>  $nodes  what one namespace of the file holds
     * @return array<Finding>
     */
    public function findings(array $nodes, string $namespace, Scope $Scope): array;
}
