<?php

use PHPStan\Analyser\Error;
use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\ApiCall\ApiCallRule;
use Zerotoprod\RatifyPlugins\PhpStan\Boundaries;
use Zerotoprod\RatifyPlugins\PhpStan\PlacedRule;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\PhpStan\Signature;

pest()->extend(FixtureRuleTestCase::class);

it('reports calls that do more than send one request', function () {
    $this->assertReportsMarkedLines(ApiCallRule::class, __DIR__.'/Fixtures/ApiCallRule.php');
});

it('checks neither the constructor nor the types when it is not told what clients and DataModels are', function () {
    $Places = new Places(['calls' => ['Acme\\Fixture\\Integrations\\<System>\\Read']]);
    $Boundaries = new Boundaries(FixtureRuleTestCase::createReflectionProvider(), $Places);
    $this->useRule(new PlacedRule($Places, new ApiCallRule($Boundaries, new Signature($Boundaries), '__invoke', [], []), in: ['calls']));
    $errors = $this->gatherAnalyserErrors([__DIR__.'/Fixtures/ApiCallRule.php']);

    expect(implode("\n", array_map(fn (Error $Error): string => $Error->getMessage(), $errors)))
        ->toContain('A call sends one request.')
        ->not->toContain('A call depends')
        ->not->toContain('A call takes')
        ->not->toContain('A call returns');
});
