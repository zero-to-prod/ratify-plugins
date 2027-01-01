<?php

use PHPStan\Analyser\Error;
use Tests\PhpStan\Fixtures\PlantedRule;
use Tests\PhpStan\PlantedRuleTestCase;

pest()->extend(PlantedRuleTestCase::class);

it('runs a rule with its options and what it shares', function () {
    $this->useRule(PlantedRule::class);
    $errors = $this->gatherAnalyserErrors([__DIR__.'/Fixtures/calls.php']);

    expect(array_map(fn (Error $Error): string => "{$Error->getLine()} {$Error->getIdentifier()} {$Error->getMessage()} {$Error->getTip()}", $errors))->toBe([
        '3 app.planted @100% <Name>::class Acme\Fixture\Rules, Acme\Fixture\Values, Acme\Data Do not.',
        '4 app.planted @100% <Name>::class Acme\Fixture\Rules, Acme\Fixture\Values, Acme\Data Do not.',
    ]);
});

it('turns off what an exemption names of it', function () {
    $this->useRule(PlantedRule::class);

    expect(array_map(fn (Error $Error): string => $Error->getLine().' '.$Error->getIdentifier(), $this->gatherAnalyserErrors([__DIR__.'/Fixtures/Off/calls.php'])))->toBe(['3 app.planted', '4 app.exempt.planted.tests.PhpStan.Fixtures.Off']);
});
