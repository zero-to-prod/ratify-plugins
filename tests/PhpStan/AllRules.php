<?php

namespace Tests\PhpStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * The rules that one check has, as a test takes only one.
 *
 * @implements Rule<Node>
 */
final readonly class AllRules implements Rule
{
    /** @param  list<Rule<Node>>  $rules */
    public function __construct(private array $rules) {}

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        return array_merge([], ...array_map(
            fn (Rule $Rule): array => $node instanceof ($Rule->getNodeType()) ? $Rule->processNode($node, $scope) : [],
            $this->rules,
        ));
    }
}
