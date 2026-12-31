<?php

use Illuminate\Support\Facades\Log;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\Laravel\BranchLog\BranchLog;
use Zerotoprod\RatifyPlugins\Laravel\BranchLog\BranchLogRule;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStanRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    FixtureRuleTestCase::define([
        new BranchLog(in: ['Acme\Fixture\Fixtures\BranchLog'], name: 'branchLog'),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/branches.php');
});

it('accepts a call that an application configures', function () {
    FixtureRuleTestCase::define([
        new BranchLog(
            in: ['Acme\Fixture\Fixtures\BranchLog'],
            name: 'branchLog',
            calls: [
                'logger' => null,
                Log::class => ['info'],
                '*' => ['info'],
                'Acme\Fixture\Fixtures\BranchLog\Audit' => ['Log*Action'],
            ],
        ),
    ]);

    $this->assertReportsMarkedLines($this->useDefined(), __DIR__.'/Fixtures/action.php');
});

it('registers its rule with all of its options', function () {
    $PhpStanRule = new BranchLog(
        in: ['Acme\Fixture'],
        instead: 'Log the outcome before the branch runs.',
        name: 'branchLog',
        except: ['Acme\Fixture\Enums'],
        mayMatchNothing: ['Acme\Fixture\Missing'],
        calls: ['logger' => null],
        identifier: 'branchTrace',
    )->define()[0];

    assert($PhpStanRule instanceof PhpStanRule);

    expect($PhpStanRule->class)->toBe(BranchLogRule::class)
        ->and($PhpStanRule->options)->toBe([
            'calls' => ['logger' => null],
            'mayMatchNothing' => ['Acme\Fixture\Missing'],
        ])
        ->and($PhpStanRule->name)->toBe('branchLog')
        ->and($PhpStanRule->in)->toBe(['Acme\Fixture'])
        ->and($PhpStanRule->except)->toBe(['Acme\Fixture\Enums'])
        ->and($PhpStanRule->mayMatchNothing)->toBe(['Acme\Fixture\Missing'])
        ->and($PhpStanRule->tip)->toBe('Log the outcome before the branch runs.')
        ->and($PhpStanRule->identifier)->toBe('branchTrace');
});

it('refuses calls that have no call', function () {
    expect(fn () => new BranchLog(in: ['Acme\Fixture'], name: 'logs', calls: []))
        ->toThrow(InvalidArgumentException::class, 'The `calls` of logs have no call, so it would report nothing.');
});
