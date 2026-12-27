<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ImpureNoun\ImpureNounRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports impure calls in a noun and nothing else', function () {
    $this->assertReportsMarkedLines(ImpureNounRule::class, __DIR__.'/Fixtures/ImpureNounRule.php');
});

it('reports impure calls in a value and nothing else', function () {
    $this->assertReportsMarkedLines(ImpureNounRule::class, __DIR__.'/Fixtures/ImpureNounRule-values.php');
});

it('reports impure calls in a rule and nothing else', function () {
    $this->assertReportsMarkedLines(ImpureNounRule::class, __DIR__.'/Fixtures/ImpureNounRule-rules.php');
});

it('reports impure calls in a mapper and nothing else', function () {
    $this->assertReportsMarkedLines(ImpureNounRule::class, __DIR__.'/Fixtures/ImpureNounRule-mappers.php');
});

it('reports the clock, files and a class without a name', function () {
    $this->assertReportsMarkedLines(ImpureNounRule::class, __DIR__.'/Fixtures/ImpureNounRule-edges.php');
});
