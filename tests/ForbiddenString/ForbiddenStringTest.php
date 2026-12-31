<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ForbiddenString\ForbiddenString;
use Zerotoprod\RatifyPlugins\ForbiddenString\ForbiddenStringRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    $this->assertRecipeReports('forbiddenString', __DIR__.'/Fixtures/ForbiddenStringRule.php');
});

it('reports each forbidden string that is a key too', function () {
    $this->assertReportsMarkedLines(
        new ForbiddenStringRule(['pending_order'], 'Use a case of SessionKey.'),
        __DIR__.'/Fixtures/keys.php',
    );
});

it('registers its rule with all of its options', function () {
    $Preset = new ForbiddenString(
        ['pending_order', 'errors'],
        'Use a case of SessionKey.',
        'sessionValue',
        in: ['Acme\Fixture'],
        except: ['Acme\Fixture\Routes'],
        mayMatchNothing: ['Acme\Fixture\Missing'],
        identifier: 'sessionString',
    );

    $PhpStanRule = $Preset->define()[0];
    assert($PhpStanRule instanceof PhpStanRule);

    expect($PhpStanRule->options)->toBe([
        'strings' => ['pending_order', 'errors'],
        'instead' => 'Use a case of SessionKey.',
    ])
        ->and($PhpStanRule->identifier)->toBe('sessionString');
});

it('refuses what would report nothing', function (Closure $build, string $message) {
    expect($build)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'no string' => [fn () => new ForbiddenString([], 'No.', 'one'), 'one has no string, so nothing would be reported.'],
    'no string in its rule' => [fn () => new ForbiddenStringRule([], 'No.'), 'ForbiddenString has no string, so nothing would be reported.'],
]);
