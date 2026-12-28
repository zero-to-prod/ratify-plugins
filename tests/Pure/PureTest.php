<?php

use Tests\PhpStan\FixtureRuleTestCase;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (array $recipes, string $fixture) {
    /** @var list<string> $recipes */
    $this->assertRecipeReports($recipes, __DIR__."/Fixtures/$fixture");
})->with([
    'a DataModel' => [['purity'], 'ImpureNounRule.php'],
    'edges' => [['purity'], 'ImpureNounRule-edges.php'],
    'mappers' => [['purity'], 'ImpureNounRule-mappers.php'],
    'rules' => [['purity'], 'ImpureNounRule-rules.php'],
    'values' => [['purity'], 'ImpureNounRule-values.php'],
]);
