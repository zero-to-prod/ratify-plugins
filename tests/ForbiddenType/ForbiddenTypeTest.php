<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenType;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenTypeRule;
use Zerotoprod\RatifyPlugins\PhpStan\Reflection;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (string $recipe, string $fixture) {
    $this->assertRecipeReports($recipe, __DIR__."/Fixtures/$fixture.php");
})->with([
    'text named as something sensitive' => ['sensitiveData', 'secrets'],
    'text named as a bucket or a generation' => ['types', 'buckets'],
    'a function that takes or returns a model' => ['types', 'models'],
    'a parameter in the root namespace, and in a folder within an allowed one' => ['types', 'modelParameter-edges'],
    'a result in the root namespace, and in a class without a name' => ['types', 'modelReturnType-edges'],
]);

it('reads the types of constants', function () {
    $Reflection = new Reflection(FixtureRuleTestCase::createReflectionProvider());

    $this->assertReportsMarkedLines(new ForbiddenTypeRule($Reflection, ['string'], 'No.', ['constant'], namesMatching: '/^token/i'), __DIR__.'/Fixtures/constants.php');
});

it('refuses a name that is not a regular expression', function () {
    new ForbiddenTypeRule(new Reflection(FixtureRuleTestCase::createReflectionProvider()), ['string'], 'No.', ['parameter'], namesMatching: 'bucket');
})->throws(InvalidArgumentException::class, '`namesMatching` is not a regular expression');

it('refuses targets it does not know, and none', function (array $targets) {
    // @phpstan-ignore argument.type
    expect(fn () => new ForbiddenType(['string'], 'No.', 'bucket', targets: $targets))
        ->toThrow(InvalidArgumentException::class, 'Give some of parameter, property, return, constant.');
})->with(['a misspelled one' => [['parameter', 'propery']], 'none' => [[]]]);
