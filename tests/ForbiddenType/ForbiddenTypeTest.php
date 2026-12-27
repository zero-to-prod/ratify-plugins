<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenType;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenTypeRule;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (string $fixture) {
    $this->assertReportsMarkedLines(ForbiddenTypeRule::class, __DIR__."/Fixtures/$fixture.php");
})->with([
    'text named as something sensitive' => ['secrets'],
    'text named as a bucket or a generation' => ['buckets'],
    'a function that takes or returns a model' => ['models'],
    'a parameter in the root namespace, and in a folder within an allowed one' => ['modelParameter-edges'],
    'a result in the root namespace, and in a class without a name' => ['modelReturnType-edges'],
]);

it('refuses a name that is not a regular expression', function () {
    new ForbiddenTypeRule(new Boundaries(FixtureRuleTestCase::createReflectionProvider()), ['string'], 'No.', ['parameter'], names: 'bucket');
})->throws(InvalidArgumentException::class, '`names` is not a regular expression');

it('refuses targets it does not know, and none', function (array $targets) {
    // @phpstan-ignore argument.type
    expect(fn () => new ForbiddenType('bucket', types: ['string'], message: 'No.', targets: $targets))
        ->toThrow(InvalidArgumentException::class, 'Give some of parameter, property, return.');
})->with(['a misspelled one' => [['parameter', 'propery']], 'none' => [[]]]);
