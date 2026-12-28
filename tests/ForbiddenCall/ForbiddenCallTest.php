<?php

use Tests\PhpStan\FixtureRuleTestCase;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (array $recipes, string $fixture) {
    /** @var list<string> $recipes */
    $this->assertRecipeReports($recipes, __DIR__."/Fixtures/$fixture");
})->with([
    'headers' => [['rawInput'], 'ForbiddenCallRule-headers.php'],
    'input' => [['rawInput'], 'ForbiddenCallRule-input.php'],
    'validation' => [['rawInput'], 'ForbiddenCallRule-validator.php'],
]);
