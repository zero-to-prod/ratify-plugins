<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ClassNameString\ClassNameString;
use Zerotoprod\RatifyPlugins\ClassNameString\ClassNameStringRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    $this->assertReportsMarkedLines(
        new ClassNameStringRule(FixtureRuleTestCase::createReflectionProvider()),
        __DIR__.'/Fixtures/ClassNameStringRule.php',
    );
});

it('registers its rule with all of its options', function () {
    $PhpStanRule = new ClassNameString(
        name: 'classNameStrings',
        in: ['Acme\Fixture'],
        except: ['Acme\Fixture\Routes'],
        mayMatchNothing: ['Acme\Fixture\Missing'],
        identifier: 'classNameString',
    )->define()[0];

    assert($PhpStanRule instanceof PhpStanRule);

    expect($PhpStanRule->class)->toBe(ClassNameStringRule::class)
        ->and($PhpStanRule->name)->toBe('classNameStrings')
        ->and($PhpStanRule->in)->toBe(['Acme\Fixture'])
        ->and($PhpStanRule->except)->toBe(['Acme\Fixture\Routes'])
        ->and($PhpStanRule->mayMatchNothing)->toBe(['Acme\Fixture\Missing'])
        ->and($PhpStanRule->identifier)->toBe('classNameString')
        ->and($PhpStanRule->options)->toBeEmpty();
});
