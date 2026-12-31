<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ForbiddenArrayKey\ForbiddenArrayKey;
use Zerotoprod\RatifyPlugins\ForbiddenArrayKey\ForbiddenArrayKeyRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    $this->assertReportsMarkedLines(
        new ForbiddenArrayKeyRule(['from' => 0], true, true),
        __DIR__.'/Fixtures/ForbiddenArrayKeyRule.php',
    );
});

it('honours builders, returns and access options', function () {
    $this->assertReportsMarkedLines(
        new ForbiddenArrayKeyRule(['make' => 0], false, true, 'Name the key as a case.'),
        __DIR__.'/Fixtures/options.php',
    );
});

it('registers its rule with all of its options', function () {
    $PhpStanRule = new ForbiddenArrayKey(
        in: ['Acme\Fixture'],
        instead: 'Write the key as a case of Source.',
        name: 'sourceKeys',
        except: ['Acme\Fixture\Enums'],
        mayMatchNothing: ['Acme\Fixture\Missing'],
        builders: ['make' => 1],
        returns: false,
        access: true,
        identifier: 'literalKey',
    )->define()[0];

    assert($PhpStanRule instanceof PhpStanRule);

    expect($PhpStanRule->class)->toBe(ForbiddenArrayKeyRule::class)
        ->and($PhpStanRule->options)->toBe([
            'builders' => ['make' => 1],
            'returns' => false,
            'access' => true,
            'instead' => 'Write the key as a case of Source.',
        ])
        ->and($PhpStanRule->name)->toBe('sourceKeys')
        ->and($PhpStanRule->in)->toBe(['Acme\Fixture'])
        ->and($PhpStanRule->except)->toBe(['Acme\Fixture\Enums'])
        ->and($PhpStanRule->mayMatchNothing)->toBe(['Acme\Fixture\Missing'])
        ->and($PhpStanRule->identifier)->toBe('literalKey');
});

it('refuses what would report nothing, or a negative position', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'nothing' => [
        fn () => new ForbiddenArrayKey(in: ['Acme\Fixture'], builders: [], returns: false, access: false),
        'ForbiddenArrayKey would report nothing: name a builder, or turn on returns or access.',
    ],
    'negative' => [
        fn () => new ForbiddenArrayKey(in: ['Acme\Fixture'], builders: ['from' => -1]),
        'The builder from has position -1, which is not 0 or more.',
    ],
]);
