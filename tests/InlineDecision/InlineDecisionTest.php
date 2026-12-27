<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\InlineDecision\InlineDecision;
use Zerotoprod\RatifyPlugins\InlineDecision\InlineDecisionRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports decisions that actions and controllers make themselves', function () {
    $this->assertReportsMarkedLines(InlineDecisionRule::class, __DIR__.'/Fixtures/InlineDecisionRule.php');
});

it('looks into switch, match, ?? and a class without a name', function () {
    $this->assertReportsMarkedLines(InlineDecisionRule::class, __DIR__.'/Fixtures/InlineDecisionRule-edges.php');
});

it('judges a trait where it is used as well', function () {
    $this->assertReportsMarkedLines(InlineDecisionRule::class, __DIR__.'/Fixtures/InlineDecisionRule-trait.php');
});

it('refuses to be checked nowhere', function () {
    new InlineDecision(in: [])->plugins();
})->throws(InvalidArgumentException::class, 'InlineDecisionRule is about nowhere.');
