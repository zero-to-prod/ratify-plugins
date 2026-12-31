<?php

use Acme\Fixture\Enums\CacheKey;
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

it('serializes and validates its enums', function () {
    $Argument = new BeStructuredArray(
        CacheKey::class,
        SessionKey::class,
        nonEmpty: false,
    );

    expect($Argument->jsonSerialize())->toBe(['beStructuredArray' => [
        'keys' => CacheKey::class,
        'values' => SessionKey::class,
        'nonEmpty' => false,
    ]])
        ->and($Argument->replacements(new String_('x')))->toBeEmpty();

    $Bad = new BeStructuredArray(stdClass::class, SessionKey::class); // @phpstan-ignore argument.type

    expect(fn () => $Bad->check(FixtureRuleTestCase::createReflectionProvider(), new Places))
        ->toThrow(InvalidArgumentException::class, 'stdClass is not an enum of strings.');
});
