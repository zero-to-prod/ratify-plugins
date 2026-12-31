<?php

use Acme\Fixture\Enums\CacheKey;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\EveryArgument\BeValueOf;
use Zerotoprod\RatifyPlugins\EveryArgument\EveryArgument;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

/** @return list<class-string<BackedEnum>> */
function beValueOfEnums(): array
{
    return [CacheKey::class];
}

it('reports the marked lines and nothing else', function () {
    require_once __DIR__.'/Fixtures/BeValueOf.php';

    FixtureRuleTestCase::define([
        new EveryArgument(
            calls: ['Acme\Fixture\Fixtures\BeValueOf\Recorder' => ['take' => 0]],
            must: new BeValueOf(beValueOfEnums()),
            instead: 'Pass a CacheKey case value.',
            name: 'cacheValue',
        ),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/BeValueOf.php');
});

it('accepts and replaces a string that is one case value', function () {
    $Argument = new BeValueOf(beValueOfEnums());

    expect($Argument->jsonSerialize())->toBe(['beValueOf' => beValueOfEnums()])
        ->and($Argument->replacements(new String_('exchange_rates')))->toHaveCount(1)
        ->and($Argument->replacements(new String_('not_a_value')))->toBeEmpty()
        ->and($Argument->replacements(new Variable('key')))->toBeEmpty();
});

it('refuses no enum, and an enum that is not a string enum', function () {
    expect(fn () => new BeValueOf([]))
        ->toThrow(InvalidArgumentException::class, 'BeValueOf has no enum, so nothing would pass.');

    $Argument = new BeValueOf([stdClass::class]); // @phpstan-ignore argument.type

    expect(fn () => $Argument->check(FixtureRuleTestCase::createReflectionProvider(), new Places))
        ->toThrow(InvalidArgumentException::class, 'stdClass is not an enum of strings.');
});
