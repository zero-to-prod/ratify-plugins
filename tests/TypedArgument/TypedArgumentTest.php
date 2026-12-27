<?php

use Tests\PhpStan\FixtureRuleTestCase;
use Zerotoprod\RatifyPlugins\PhpStan\Places;
use Zerotoprod\RatifyPlugins\TypedArgument\TypedArgumentRule;

pest()->extend(FixtureRuleTestCase::class);

it('reports the marked lines and nothing else', function (string $fixture) {
    $this->assertReportsMarkedLines(TypedArgumentRule::class, __DIR__."/Fixtures/$fixture.php");
})->with(['a page without props of its own' => ['page'], 'a body without a model' => ['body'], 'a value of the session without a model' => ['session']]);

it('is off where no folder is there to take one from', function () {
    $Rule = new TypedArgumentRule(new Places(['props' => []]), FixtureRuleTestCase::createReflectionProvider(), 'No.', from: ['props'], calls: ['trim' => 0]);
    $this->useRule($Rule);

    expect($this->gatherAnalyserErrors([__DIR__.'/Fixtures/page.php']))->toBeEmpty();
});

it('refuses an attribute that does not exist', function () {
    // @phpstan-ignore argument.type
    new TypedArgumentRule(new Places, FixtureRuleTestCase::createReflectionProvider(), 'No.', from: [], calls: [], attribute: 'Missing\Attribute');
})->throws(InvalidArgumentException::class, '`attribute` names Missing\Attribute');
