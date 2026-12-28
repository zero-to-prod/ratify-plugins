<?php

namespace Tests\PhpStan\Fixtures;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use Zerotoprod\RatifyPlugins\PhpStan\Finding;
use Zerotoprod\RatifyPlugins\PhpStan\NodeCheck;

/**
 * A rule for the tests of the tool. It reports a call by one of the names.
 *
 * @implements NodeCheck<FuncCall>
 */
final readonly class PlantedRule implements NodeCheck
{
    /** @param  list<string>  $layers  the values of cases */
    public function __construct(private PlantedNames $PlantedNames, private string $message, private array $layers, private string $name = 'strlen') {}

    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    public function findings(Node $Node, Scope $Scope): array
    {
        $name = $Node->name instanceof Name ? $Node->name->toString() : '';

        if ($name !== $this->name || ! in_array($name, $this->PlantedNames->names, true)) {
            return [];
        }

        return [new Finding($Node->getStartLine(), "$this->message ".implode(', ', $this->layers))];
    }
}
