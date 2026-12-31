<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ConstKeys\ConstKeys;
use Zerotoprod\RatifyPlugins\ConstKeys\ConstKeysRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    $this->assertReportsMarkedLines(new ConstKeysRule, __DIR__.'/Fixtures/ConstKeysRule.php');
});

it('registers its rule with all of its options', function () {
    $PhpStanRule = new ConstKeys(
        name: 'constKeys',
        in: ['Acme\Fixture'],
        except: ['Acme\Fixture\Sources'],
        mayMatchNothing: ['Acme\Fixture\Missing'],
        identifier: 'selfNamedConstant',
    )->define()[0];

    assert($PhpStanRule instanceof PhpStanRule);

    expect($PhpStanRule->class)->toBe(ConstKeysRule::class)
        ->and($PhpStanRule->name)->toBe('constKeys')
        ->and($PhpStanRule->in)->toBe(['Acme\Fixture'])
        ->and($PhpStanRule->except)->toBe(['Acme\Fixture\Sources'])
        ->and($PhpStanRule->mayMatchNothing)->toBe(['Acme\Fixture\Missing'])
        ->and($PhpStanRule->identifier)->toBe('selfNamedConstant')
        ->and($PhpStanRule->options)->toBeEmpty();
});
