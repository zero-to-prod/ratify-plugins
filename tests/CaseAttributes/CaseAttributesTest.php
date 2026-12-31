<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\CaseAttributes\CaseAttributes;
use Zerotoprod\RatifyPlugins\CaseAttributes\CaseAttributesRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

pest()->extend(FixtureRuleTestCase::class);

/** @return class-string */
function caseAttribute(string $name): string
{
    require_once __DIR__.'/Fixtures/attributes.php';

    $attribute = "Acme\\Fixture\\Fixtures\\CaseAttributes\\$name";

    if (! class_exists($attribute)) {
        throw new InvalidArgumentException("There is no attribute $attribute.");
    }

    return $attribute;
}

it('reports the marked lines and nothing else', function () {
    $this->assertReportsMarkedLines(
        new CaseAttributesRule([caseAttribute('Derived'), caseAttribute('Composed')], [caseAttribute('ConfigKeys')]),
        __DIR__.'/Fixtures/attributes.php',
    );
});

it('uses the basename of a single attribute in its message', function () {
    $this->assertReportsMarkedLines(
        new CaseAttributesRule([caseAttribute('Derived')], []),
        __DIR__.'/Fixtures/single.php',
    );
});

it('registers its rule with all of its options', function () {
    $PhpStanRule = new CaseAttributes(
        attributes: [caseAttribute('Derived'), caseAttribute('Composed')],
        instead: 'Give every case the attribute of its Source.',
        name: 'caseAttributes',
        in: ['Acme\\Fixture'],
        except: ['Acme\\Fixture\\Enums'],
        mayMatchNothing: ['Acme\\Fixture\\Missing'],
        unless: [caseAttribute('ConfigKeys')],
        identifier: 'enumCaseAttributes',
    )->define()[0];

    assert($PhpStanRule instanceof PhpStanRule);

    expect($PhpStanRule->class)->toBe(CaseAttributesRule::class)
        ->and($PhpStanRule->options)->toBe([
            'attributes' => [caseAttribute('Derived'), caseAttribute('Composed')],
            'unless' => [caseAttribute('ConfigKeys')],
        ])
        ->and($PhpStanRule->name)->toBe('caseAttributes')
        ->and($PhpStanRule->in)->toBe(['Acme\\Fixture'])
        ->and($PhpStanRule->except)->toBe(['Acme\\Fixture\\Enums'])
        ->and($PhpStanRule->mayMatchNothing)->toBe(['Acme\\Fixture\\Missing'])
        ->and($PhpStanRule->tip)->toBe('Give every case the attribute of its Source.')
        ->and($PhpStanRule->identifier)->toBe('enumCaseAttributes');
});

it('refuses no attribute', function () {
    expect(fn () => new CaseAttributes([]))
        ->toThrow(InvalidArgumentException::class, 'CaseAttributes has no attribute, so every case would be reported.');
});
