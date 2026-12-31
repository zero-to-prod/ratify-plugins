<?php

use Acme\Fixture\Enums\CacheKey;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\EveryArgument\BeCaseOf;
use Zerotoprod\RatifyPlugins\EveryArgument\NotBeText;
use Zerotoprod\RatifyPlugins\ExpectationArgument\ExpectationArgument;
use Zerotoprod\RatifyPlugins\ExpectationArgument\ExpectationArgumentRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    FixtureRuleTestCase::define([
        new ExpectationArgument(
            must: new BeCaseOf([CacheKey::class]),
            instead: 'Pass a case of CacheKey.',
            name: 'cacheCase',
            position: 'last',
            minArguments: 2,
        ),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/last.php');
});

it('checks every argument when position is null', function () {
    FixtureRuleTestCase::define([
        new ExpectationArgument(
            must: new BeCaseOf([CacheKey::class]),
            instead: 'Pass a case of CacheKey.',
            name: 'cacheCaseAll',
        ),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/all.php');
});

it('checks a named argument at an index', function () {
    FixtureRuleTestCase::define([
        new ExpectationArgument(
            must: new BeCaseOf([CacheKey::class]),
            instead: 'Pass a case of CacheKey.',
            name: 'cacheCaseAt',
            position: 0,
            parameters: ['item'],
        ),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/position.php');
});

it('returns replacements from its argument', function () {
    FixtureRuleTestCase::define([
        new ExpectationArgument(
            must: new NotBeText([CacheKey::class => null]),
            instead: 'Pass a case of CacheKey, not its text.',
            name: 'cacheText',
        ),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/fix.php');
});

it('registers its rule with all of its options', function () {
    $must = new BeCaseOf([CacheKey::class]);
    $PhpStanRule = new ExpectationArgument(
        must: $must,
        instead: 'Pass a case of CacheKey.',
        name: 'cacheCase',
        in: ['Acme\Fixture'],
        except: ['Acme\Fixture\Enums'],
        mayMatchNothing: ['Acme\Fixture\Missing'],
        expectations: ['shouldReceive'],
        with: 'with',
        position: 'last',
        minArguments: 2,
        parameters: ['item'],
        identifier: 'mockCase',
    )->define()[0];

    assert($PhpStanRule instanceof PhpStanRule);

    expect($PhpStanRule->class)->toBe(ExpectationArgumentRule::class)
        ->and($PhpStanRule->options)->toBe([
            'must' => [$must],
            'instead' => 'Pass a case of CacheKey.',
            'expectations' => ['shouldReceive'],
            'with' => 'with',
            'position' => 'last',
            'minArguments' => 2,
            'parameters' => ['item'],
        ])
        ->and($PhpStanRule->name)->toBe('cacheCase')
        ->and($PhpStanRule->in)->toBe(['Acme\Fixture'])
        ->and($PhpStanRule->except)->toBe(['Acme\Fixture\Enums'])
        ->and($PhpStanRule->mayMatchNothing)->toBe(['Acme\Fixture\Missing'])
        ->and($PhpStanRule->identifier)->toBe('mockCase');
});

it('refuses invalid options', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'no must' => [
        fn () => new ExpectationArgument(must: [], instead: 'X.', name: 'one'),
        'one has nothing that its argument must be.',
    ],
    'no expectations' => [
        fn () => new ExpectationArgument(must: new BeCaseOf([CacheKey::class]), instead: 'X.', name: 'one', expectations: []),
        'one has no expectation method.',
    ],
    'empty with' => [
        fn () => new ExpectationArgument(must: new BeCaseOf([CacheKey::class]), instead: 'X.', name: 'one', with: ''),
        'one has no method whose arguments are checked.',
    ],
    'bad position' => [
        fn () => new ExpectationArgument(must: new BeCaseOf([CacheKey::class]), instead: 'X.', name: 'one', position: -1),
        'The position of one is -1, which is not an index, `last` or null.',
    ],
    'negative min' => [
        fn () => new ExpectationArgument(must: new BeCaseOf([CacheKey::class]), instead: 'X.', name: 'one', minArguments: -1),
        'The minArguments of one is -1, which is not 0 or more.',
    ],
]);
