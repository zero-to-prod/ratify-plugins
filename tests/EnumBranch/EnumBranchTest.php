<?php

use PHPStan\Analyser\Error;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\EnumBranch\EnumBranch;
use Zerotoprod\RatifyPlugins\EnumBranch\EnumBranchRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    FixtureRuleTestCase::define([new EnumBranch(in: ['Acme\Fixture\Actions'])]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/EnumBranchRule.php');
});

it('reports a method that compares more cases than its maxCases allows', function () {
    FixtureRuleTestCase::define([new EnumBranch(in: ['Acme\Fixture\Actions'], maxCases: 2)]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/EnumBranchRule-maxCases.php');
});

it('says what it chooses by, and what to do instead, in each message', function (array $given, string $answer) {
    FixtureRuleTestCase::define([new EnumBranch(...['in' => ['Acme\Fixture\Actions'], ...$given])]);
    $this->useDefined();
    require_once __DIR__.'/Fixtures/EnumBranchRule.php';

    $messages = array_map(fn (Error $Error): string => $Error->getMessage(), $this->gatherAnalyserErrors([__DIR__.'/Fixtures/EnumBranchRule.php']));

    expect($messages)->toHaveCount(8)
        ->each->toBe("This method chooses by the cases of Acme\Fixture\Actions\Fixtures\EnumBranch\Status. $answer");
})->with([
    'by default' => [[], 'Put the answer on each case, as an attribute.'],
    'as given' => [['instead' => 'Give each case its answer.'], 'Give each case its answer.'],
]);

it('registers its rule with all of its options', function () {
    $PhpStanRule = new EnumBranch(
        in: ['Acme\Fixture'],
        instead: 'Give each case its answer.',
        name: 'enumBranch',
        except: ['Acme\Fixture\Enums'],
        mayMatchNothing: ['Acme\Fixture\Missing'],
        maxCases: 2,
    )->define()[0];

    assert($PhpStanRule instanceof PhpStanRule);

    expect($PhpStanRule->class)->toBe(EnumBranchRule::class)
        ->and($PhpStanRule->options)->toBe(['instead' => 'Give each case its answer.', 'maxCases' => 2])
        ->and($PhpStanRule->name)->toBe('enumBranch')
        ->and($PhpStanRule->in)->toBe(['Acme\Fixture'])
        ->and($PhpStanRule->except)->toBe(['Acme\Fixture\Enums'])
        ->and($PhpStanRule->mayMatchNothing)->toBe(['Acme\Fixture\Missing'])
        ->and($PhpStanRule->tip)->toBeNull();
});

it('takes one case and the put-on-each-case advice when nothing else is given', function () {
    $PhpStanRule = new EnumBranch(in: ['Acme\Fixture'])->define()[0];

    assert($PhpStanRule instanceof PhpStanRule);

    expect($PhpStanRule->class)->toBe(EnumBranchRule::class)
        ->and($PhpStanRule->options)->toBe(['instead' => 'Put the answer on each case, as an attribute.', 'maxCases' => 1])
        ->and($PhpStanRule->name)->toBeNull()
        ->and($PhpStanRule->except)->toBeEmpty()
        ->and($PhpStanRule->mayMatchNothing)->toBeEmpty();
});

it('accepts a maxCases of zero, which refuses any case that is compared', function () {
    $PhpStanRule = new EnumBranch(in: ['Acme\Fixture'], maxCases: 0)->define()[0];

    assert($PhpStanRule instanceof PhpStanRule);

    expect($PhpStanRule->options)->toHaveKey('maxCases', 0);
});

it('refuses a maxCases below zero', function () {
    expect(fn () => new EnumBranch(in: ['Acme\Fixture'], maxCases: -1))
        ->toThrow(InvalidArgumentException::class, 'EnumBranch has a maxCases below zero, which is no number of cases.');
});
