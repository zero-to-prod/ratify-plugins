<?php

namespace Tests\PhpStan\Fixtures\Twin;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;

/**
 * Has the name of another rule.
 *
 * @implements NodeCheck<FuncCall>
 */
final readonly class PlantedRule implements NodeCheck
{
    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        return [];
    }
}
