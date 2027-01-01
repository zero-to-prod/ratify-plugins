<?php

use Acme\Fixture\Enums\CacheKey;
use Acme\Fixture\Enums\LogValue;
use Acme\Fixture\Enums\SessionKey;
use PhpParser\Node\Scalar\String_;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\EveryArgument\BeStructuredArray;
use Zerotoprod\RatifyPlugins\EveryArgument\EveryArgument;
use Zerotoprod\RatifyPlugins\PhpStan\Places;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    require_once __DIR__.'/Fixtures/BeStructuredArray.php';

    FixtureRuleTestCase::define([
        new EveryArgument(
            calls: ['Acme\Fixture\Fixtures\BeStructuredArray\Recorder' => ['take' => 0]],
            must: new BeStructuredArray(CacheKey::class, SessionKey::class),
            instead: 'Name keys with CacheKey and fixed values with SessionKey.',
            name: 'context',
        ),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/BeStructuredArray.php');
});

it('allows an empty array when nonEmpty is false', function () {
    require_once __DIR__.'/Fixtures/BeStructuredArrayOptional.php';

    FixtureRuleTestCase::define([
        new EveryArgument(
            calls: ['Acme\Fixture\Fixtures\BeStructuredArrayOptional\Recorder' => ['take' => 0]],
            must: new BeStructuredArray(
                CacheKey::class,
                SessionKey::class,
                nonEmpty: false,
            ),
            instead: 'Name keys with CacheKey and fixed values with SessionKey.',
            name: 'optionalContext',
        ),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/BeStructuredArrayOptional.php');
});

it('accepts values from several enums', function () {
    require_once __DIR__.'/Fixtures/BeStructuredArrayValues.php';

    FixtureRuleTestCase::define([
        new EveryArgument(
            calls: ['Acme\Fixture\Fixtures\BeStructuredArrayValues\Recorder' => ['take' => 0]],
            must: new BeStructuredArray(CacheKey::class, [SessionKey::class, LogValue::class]),
            instead: 'Name keys with CacheKey and fixed values with SessionKey or LogValue.',
            name: 'context',
        ),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/BeStructuredArrayValues.php');
});

it('serializes and validates one or more value enums', function () {
    $Argument = new BeStructuredArray(
        CacheKey::class,
        SessionKey::class,
        nonEmpty: false,
    );
    $Many = new BeStructuredArray(
        CacheKey::class,
        [SessionKey::class, LogValue::class],
        nonEmpty: false,
    );

    expect($Argument->jsonSerialize())->toBe(['beStructuredArray' => [
        'keys' => CacheKey::class,
        'values' => SessionKey::class,
        'nonEmpty' => false,
    ]])
        ->and($Many->jsonSerialize())->toBe(['beStructuredArray' => [
            'keys' => CacheKey::class,
            'values' => [SessionKey::class, LogValue::class],
            'nonEmpty' => false,
        ]])
        ->and($Argument->replacements(new String_('x')))->toBeEmpty();

    $Bad = new BeStructuredArray(stdClass::class, SessionKey::class); // @phpstan-ignore argument.type
    $BadValue = new BeStructuredArray(CacheKey::class, [LogValue::class, stdClass::class]); // @phpstan-ignore argument.type

    expect(fn () => $Bad->check(FixtureRuleTestCase::createReflectionProvider(), new Places))
        ->toThrow(InvalidArgumentException::class, 'stdClass is not an enum of strings.');

    expect(fn () => $BadValue->check(FixtureRuleTestCase::createReflectionProvider(), new Places))
        ->toThrow(InvalidArgumentException::class, 'stdClass is not an enum of strings.')
        ->and(fn () => new BeStructuredArray(CacheKey::class, []))->toThrow(InvalidArgumentException::class, 'BeStructuredArray has no value enum, so nothing would pass.');
});

it('requires the required keys in the outer array only', function () {
    require_once __DIR__.'/Fixtures/BeStructuredArrayRequired.php';

    FixtureRuleTestCase::define([
        new EveryArgument(
            calls: ['Acme\Fixture\Fixtures\BeStructuredArrayRequired\Recorder' => ['take' => 0]],
            must: new BeStructuredArray(SessionKey::class, CacheKey::class, required: [SessionKey::pendingOrder, SessionKey::errors]),
            instead: 'Name keys with SessionKey, fix values with CacheKey, and include pendingOrder and errors.',
            name: 'requiredKeys',
        ),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/BeStructuredArrayRequired.php');
});

it('serializes required keys only when there are some', function () {
    $Plain = new BeStructuredArray(CacheKey::class, SessionKey::class);
    $Required = new BeStructuredArray(SessionKey::class, CacheKey::class, required: [SessionKey::pendingOrder, SessionKey::errors]);

    expect($Plain->jsonSerialize())->toBe(['beStructuredArray' => [
        'keys' => CacheKey::class,
        'values' => SessionKey::class,
        'nonEmpty' => true,
    ]])
        ->and($Required->jsonSerialize())->toBe(['beStructuredArray' => [
            'keys' => SessionKey::class,
            'values' => CacheKey::class,
            'nonEmpty' => true,
            'required' => ['pendingOrder', 'errors'],
        ]])
        ->and(fn () => new BeStructuredArray(SessionKey::class, CacheKey::class, required: [CacheKey::exchangeRates]))->toThrow(InvalidArgumentException::class, 'requires a key that is not a case of Acme\Fixture\Enums\SessionKey');
});
