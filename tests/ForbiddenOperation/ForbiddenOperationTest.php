<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ForbiddenOperation\ForbiddenOperation;
use Zerotoprod\RatifyPlugins\ForbiddenOperation\ForbiddenOperationRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (array $recipes, string $fixture) {
    /** @var list<string> $recipes */
    $this->assertRecipeReports($recipes, __DIR__."/Fixtures/$fixture");
})->with([
    'counting a revision' => [['arithmetic'], 'ArithmeticOnNameRule.php'],
]);

it('applies any binary operator', function () {
    $operators = ForbiddenOperation::operators;

    $this->assertReportsMarkedLines(new ForbiddenOperationRule($operators, '/token$/i', 'No.'), __DIR__.'/Fixtures/operators.php');
});

it('refuses what would report less', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'no operators' => [fn () => new ForbiddenOperation([], '/a/', 'No.', 'one'), 'one has no operators.'],
    'an operator' => [fn () => new ForbiddenOperation(['=~'], '/a/', 'No.', 'one'), 'one has =~ among its operators'],
    'an operand' => [fn () => new ForbiddenOperation(['+'], '/a/', 'No.', 'one', operand: 'text'), 'one has text as its operand'],
    'a name' => [fn () => new ForbiddenOperationRule(['+'], 'a', 'No.'), '`namesMatching` is not a regular expression'],
]);
