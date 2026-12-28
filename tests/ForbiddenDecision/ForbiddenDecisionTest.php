<?php

use Tests\PhpStan\FixtureRuleTestCase;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (array $recipes, string $fixture) {
    /** @var list<string> $recipes */
    $this->assertRecipeReports($recipes, __DIR__."/Fixtures/$fixture");
})->with([
    'decisions' => [['inlineDecision'], 'ForbiddenDecisionRule.php'],
    'edges' => [['inlineDecision'], 'ForbiddenDecisionRule-edges.php'],
    'a trait' => [['inlineDecision'], 'ForbiddenDecisionRule-trait.php'],
]);
