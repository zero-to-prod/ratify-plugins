<?php

use Acme\Fixture\Enums\CacheKey;
use Acme\Fixture\Enums\StatusCode;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\Int_;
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

it('reports the marked lines of an int-backed enum and nothing else', function () {
    require_once __DIR__.'/Fixtures/BeValueOfInt.php';

    FixtureRuleTestCase::define([
        new EveryArgument(
            calls: ['Acme\Fixture\Fixtures\BeValueOfInt\Recorder' => ['take' => 0]],
            must: new BeValueOf([StatusCode::class]),
            instead: 'Pass a StatusCode case value.',
            name: 'statusCode',
        ),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/BeValueOfInt.php');
});

it('accepts and replaces a literal that is one case value', function () {
    $Argument = new BeValueOf(beValueOfEnums());

    expect($Argument->jsonSerialize())->toBe(['beValueOf' => beValueOfEnums()])
        ->and($Argument->replacements(new String_('exchange_rates')))->toHaveCount(1)
        ->and($Argument->replacements(new String_('not_a_value')))->toBeEmpty()
        ->and($Argument->replacements(new Variable('key')))->toBeEmpty();

    $Status = new BeValueOf([StatusCode::class]);

    expect($Status->jsonSerialize())->toBe(['beValueOf' => [StatusCode::class]])
        ->and($Status->replacements(new Int_(200)))->toHaveCount(1)
        ->and($Status->replacements(new Int_(500)))->toBeEmpty()
        ->and($Status->replacements(new String_('200')))->toBeEmpty()
        ->and(fn () => $Status->check(FixtureRuleTestCase::createReflectionProvider(), new Places))->not->toThrow(InvalidArgumentException::class);
});

it('refuses no enum, and an enum that is not backed', function () {
    expect(fn () => new BeValueOf([]))
        ->toThrow(InvalidArgumentException::class, 'BeValueOf has no enum, so nothing would pass.');

    $Argument = new BeValueOf([stdClass::class]); // @phpstan-ignore argument.type
    $Unit = new BeValueOf([RoundingMode::class]); // @phpstan-ignore argument.type

    expect(fn () => $Argument->check(FixtureRuleTestCase::createReflectionProvider(), new Places))
        ->toThrow(InvalidArgumentException::class, 'stdClass is not a backed enum.');

    expect(fn () => $Unit->check(FixtureRuleTestCase::createReflectionProvider(), new Places))
        ->toThrow(InvalidArgumentException::class, 'RoundingMode is not a backed enum.');
});
