<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\SourceKey\SourceKey;
use Zerotoprod\RatifyPlugins\SourceKey\SourceKeyRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    $this->assertReportsMarkedLines(SourceKeyRule::class, __DIR__.'/Fixtures/SourceKeyRule.php');
});

it('takes the names of the properties, or what an attribute reads instead', function () {
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();
    $Places = new Places(['app' => ['Fixtures']]);
    $Boundaries = new Boundaries($ReflectionProvider, $Places, ['dataModel' => [DataModel::class]]);
    $this->assertReportsMarkedLines(
        new SourceKeyRule($Boundaries, $Places, $ReflectionProvider, ['from'], Describe::class, 'from', keysFrom: 'property', dynamicKeys: 'allow'),
        __DIR__.'/Fixtures/SourceKeyRule-property.php',
    );
});

it('refuses a property that the attribute does not have', function () {
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();
    new SourceKeyRule(
        new Boundaries($ReflectionProvider),
        new Places,
        $ReflectionProvider,
        ['from'],
        Describe::class,
        'missing',
        'attribute',
        'report',
    );
})->throws(InvalidArgumentException::class, 'attributeProperty names missing');

it('refuses to be on when nothing says what a DataModel is', function (?string $attribute, string $keysFrom) {
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();
    /** @var class-string|null $attribute */
    expect(fn () => new SourceKeyRule(new Boundaries($ReflectionProvider), new Places, $ReflectionProvider, ['from'], $attribute, 'from', $keysFrom, 'report'))
        ->toThrow(InvalidArgumentException::class, 'Register the plugin DataModels');
})->with([
    'with an attribute' => [Describe::class, 'attribute'],
    'with the names of the properties' => [null, 'property'],
]);

it('refuses what it does not know', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'where the keys are' => [fn () => new SourceKey(keysFrom: 'attribut'), 'keysFrom is attribut, which is none of attribute, property.'],
    'what to do with a dynamic key' => [fn () => new SourceKey(dynamicKeys: 'ignore'), 'dynamicKeys is ignore, which is none of report, allow.'],
]);
