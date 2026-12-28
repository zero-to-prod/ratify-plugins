<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\NamedAfterType\NamedAfterType;
use Zerotoprod\RatifyPlugins\NamedAfterType\NamedAfterTypeRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function () {
    $this->assertReportsMarkedLines(new NamedAfterTypeRule(['parameter', 'property']), __DIR__.'/Fixtures/names.php');
});

it('refuses targets it does not know, and none', function (array $targets) {
    // @phpstan-ignore argument.type
    expect(fn () => new NamedAfterType(name: 'names', targets: $targets))
        ->toThrow(InvalidArgumentException::class, 'Give some of parameter, property.');
})->with(['a misspelled one' => [['parameter', 'propery']], 'none' => [[]]]);
