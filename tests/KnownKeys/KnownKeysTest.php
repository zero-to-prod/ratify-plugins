<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\Ratify\Selectors\UsingTrait;
use Zerotoprod\RatifyPlugins\KnownKeys\KnownKeys;
use Zerotoprod\RatifyPlugins\KnownKeys\KnownKeysRule;
use Zerotoprod\RatifyPlugins\PhpStan\ClassMatcher;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

/** @param  class-string|null  $attribute */
function knownKeysRule(?string $attribute, ?string $property, bool $orPropertyName = true): KnownKeysRule
{
    $ReflectionProvider = FixtureRuleTestCase::createReflectionProvider();
    $of = new ClassMatcher($ReflectionProvider, new Places, new UsingTrait(DataModel::class));

    return new KnownKeysRule($ReflectionProvider, $of, ['from' => 0, '__construct' => 0], $attribute, $property, $orPropertyName, allowDynamic: true);
}

it('reports the marked lines and nothing else', function () {
    $this->assertRecipeReports('knownKeys', __DIR__.'/Fixtures/SourceKeyRule.php');
});

it('takes the names of the properties, or what an attribute reads instead', function () {
    $this->assertReportsMarkedLines(knownKeysRule(Describe::class, 'from'), __DIR__.'/Fixtures/SourceKeyRule-property.php');
});

it('sees what builds, in any case, and new', function () {
    $this->assertReportsMarkedLines(knownKeysRule(null, null), __DIR__.'/Fixtures/builders.php');
});

it('refuses a property that the attribute does not have', function () {
    knownKeysRule(Describe::class, 'missing');
})->throws(InvalidArgumentException::class, 'attributeProperty names missing');

it('refuses what would report nothing', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'no builders' => [fn () => new KnownKeys(new UsingTrait(DataModel::class), name: 'one', builders: []), 'one has no builders.'],
    'an attribute without its property' => [fn () => new KnownKeys(new UsingTrait(DataModel::class), name: 'one', attribute: Describe::class), 'one has an attribute, and no attributeProperty.'],
    'no keys at all' => [fn () => new KnownKeys(new UsingTrait(DataModel::class), name: 'one', orPropertyName: false), 'one has no attribute'],
]);
